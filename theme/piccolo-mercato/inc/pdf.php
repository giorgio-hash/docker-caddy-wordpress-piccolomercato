<?php
function pm_pdf_text(string $html): string {
    return trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function pm_send_pdf(string $title, string $content, string $filename, bool $download): void {
    $autoload = get_theme_file_path('vendor/autoload.php');
    if (!is_readable($autoload)) {
        wp_die('Documento momentaneamente non disponibile.', 'Documento non disponibile', ['response' => 503]);
    }
    require_once $autoload;

    $options = new Dompdf\Options([
        'isRemoteEnabled' => false,
        'isPhpEnabled' => false,
        'isJavascriptEnabled' => false,
        'defaultFont' => 'DejaVu Sans',
    ]);
    $pdf = new Dompdf\Dompdf($options);
    $pdf->setPaper('A4');
    $name = get_bloginfo('name');
    $html = '<!doctype html><html lang="it"><meta charset="utf-8"><title>' . esc_html($title) . '</title><style>
        @page { margin: 47pt 49pt 55pt; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; line-height: 1.5; color: #24271f; }
        .brand { border-bottom: 3pt solid #536a34; padding-bottom: 12pt; font-size: 11pt; font-weight: bold; color: #465735; }
        h1 { margin: 20pt 0 7pt; font-size: 25pt; color: #252e1c; line-height: 1.2; }
        h2 { margin: 16pt 0 4pt; font-size: 13pt; color: #3c492e; page-break-after: avoid; }
        p { margin: 0 0 9pt; }
        .metadata { color: #50574c; margin-bottom: 17pt; }
        table { border-collapse: collapse; width: 100%; margin-top: 12pt; }
        th, td { padding: 8pt; border-bottom: 1pt solid #e0e5d7; text-align: left; }
        th { background: #e9eedf; font-weight: bold; }
        .number { text-align: right; white-space: nowrap; }
        .totals { width: 57%; margin-left: 43%; page-break-inside: avoid; }
        .addresses { margin-top: 0; }
        .addresses td { padding: 0 12pt 0 0; width: 50%; border: 0; vertical-align: top; }
        .addresses h2 { margin-top: 0; }
        .totals tr:last-child { background: #e9eedf; font-weight: bold; }
        </style><body><div class="brand">' . esc_html($name) . '</div><h1>' . esc_html($title) . '</h1>' . $content . '</body></html>';
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->render();
    $canvas = $pdf->getCanvas();
    $canvas->page_text(49, 803, '{PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [.3, .34, .27]);

    nocache_headers();
    header('X-Content-Type-Options: nosniff');
    $pdf->stream($filename, ['Attachment' => $download]);
    exit;
}

function pm_receipt_content(WC_Order $order): string {
    $date = $order->get_date_created();
    $money = ['currency' => $order->get_currency()];
    $billing = $order->get_formatted_billing_address();
    $shipping = $order->get_formatted_shipping_address();
    ob_start();
    ?>
    <p class="metadata">
        Ordine n. <?php echo esc_html($order->get_order_number()); ?><br>
        <?php if ($date) : ?>Data: <?php echo esc_html(wc_format_datetime($date, 'd/m/Y H:i')); ?><br><?php endif; ?>
        Stato: <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?><br>
        Metodo di pagamento: <?php echo esc_html($order->get_payment_method_title()); ?>
    </p>
    <?php if ($shipping && $shipping !== $billing) : ?>
        <table class="addresses" role="presentation"><tbody><tr>
            <td><h2>Intestatario</h2><p><?php echo wp_kses($billing, ['br' => []]); ?></p></td>
            <td><h2>Spedizione</h2><p><?php echo wp_kses($shipping, ['br' => []]); ?></p></td>
        </tr></tbody></table>
    <?php else : ?>
        <h2><?php echo $shipping ? 'Intestatario e spedizione' : 'Intestatario'; ?></h2>
        <p><?php echo wp_kses($billing, ['br' => []]); ?></p>
    <?php endif; ?>
    <h2>Articoli</h2>
    <table><thead><tr><th>Articolo</th><th class="number">Quantità</th><th class="number">Importo</th></tr></thead><tbody>
    <?php foreach ($order->get_items() as $item) : ?>
        <tr><td><?php echo esc_html($item->get_name()); ?></td><td class="number"><?php echo esc_html($item->get_quantity()); ?></td><td class="number"><?php echo esc_html(pm_pdf_text(wc_price($item->get_subtotal(), $money))); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <table class="totals"><tbody>
    <?php
    $totals = $order->get_order_item_totals();
    unset($totals['payment_method']);
    foreach ($totals as $total) :
        ?>
        <tr><td><?php echo esc_html(rtrim(pm_pdf_text($total['label']), ':')); ?></td><td class="number"><?php echo esc_html(pm_pdf_text($total['value'])); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php
    return ob_get_clean();
}

add_action('template_redirect', function () {
    if (get_query_var('pm_privacy_pdf') === '1') {
        $policy = get_post((int) get_option('wp_page_for_privacy_policy'));
        if (!$policy || $policy->post_status !== 'publish' || post_password_required($policy)) {
            wp_die('Documento non disponibile.', '', ['response' => 404]);
        }
        $content = wpautop(wp_kses($policy->post_content, [
            'p' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [],
            'a' => ['href' => []], 'br' => [], 'strong' => [], 'em' => [],
        ]));
        pm_send_pdf(get_the_title($policy), $content, 'privacy-policy.pdf', isset($_GET['download']));
    }

    if (!isset($_GET['pm_receipt']) || !function_exists('wc_get_order')) {
        return;
    }

    $id = absint($_GET['pm_receipt']);
    $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? ''));
    $order = $id ? wc_get_order($id) : false;
    $customer = $order ? $order->get_customer_id() : 0;
    $session_orders = WC()->session ? WC()->session->get('pm_receipt_orders', []) : [];
    $allowed = $customer ? get_current_user_id() === $customer : in_array($id, $session_orders, true);
    if (!$order || !$allowed || !wp_verify_nonce($nonce, 'pm_receipt_' . $id) || !pm_receipt_is_available($order)) {
        wp_die('Ricevuta non disponibile.', 'Ricevuta non disponibile', ['response' => 404]);
    }

    pm_send_pdf('Ricevuta d’ordine', pm_receipt_content($order), 'ricevuta-' . $id . '.pdf', true);
}, 1);

add_action('init', function () {
    add_rewrite_rule('^privacy-policy\.pdf$', 'index.php?pm_privacy_pdf=1', 'top');
});

add_filter('query_vars', function (array $vars): array {
    $vars[] = 'pm_privacy_pdf';
    return $vars;
});

function pm_privacy_pdf_url(): string {
    return get_option('permalink_structure') ? home_url('/privacy-policy.pdf') : add_query_arg('pm_privacy_pdf', '1', home_url('/'));
}