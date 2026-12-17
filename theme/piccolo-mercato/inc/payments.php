<?php
if (wp_get_environment_type() !== 'local') {
    return;
}

add_filter('woocommerce_payment_gateways', static function (array $gateways): array {
    require_once get_theme_file_path('inc/local-gateways.php');
    return array_merge($gateways, [PM_Card_Gateway::class, PM_Credit_Gateway::class]);
});

add_filter('woocommerce_get_query_vars', static function (array $vars): array {
    $vars['pm-credit'] = 'portafoglio';
    return $vars;
});

add_filter('woocommerce_account_menu_items', static function (array $items): array {
    $result = [];
    foreach ($items as $key => $label) {
        if ($key === 'customer-logout') {
            $result['pm-credit'] = 'Portafoglio';
        }
        $result[$key] = $label;
    }
    return $result;
});

function pm_wallet_entries(int $user_id): array {
    $entries = get_user_meta($user_id, '_pm_wallet_entries', true);
    return is_array($entries) ? $entries : [];
}

function pm_wallet_balance(array $entries): int {
    return array_sum(array_column($entries, 'amount'));
}

function pm_wallet_apply(int $user_id, string $key, int $amount, ?string $required_entry = null): bool {
    global $wpdb;
    $lock = 'pm-wallet-' . md5($wpdb->usermeta . ':' . $user_id);
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== 1) {
        return false;
    }

    try {
        wp_cache_delete($user_id, 'user_meta');
        $entries = pm_wallet_entries($user_id);
        if (isset($entries[$key])) {
            return $entries[$key]['amount'] === $amount;
        }
        if (($required_entry && !isset($entries[$required_entry])) || pm_wallet_balance($entries) + $amount < 0) {
            return false;
        }
        $entries[$key] = ['amount' => $amount, 'at' => time()];
        return (bool) update_user_meta($user_id, '_pm_wallet_entries', $entries);
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

function pm_wallet_amounts(): array {
    return [1000, 2500, 5000];
}

function pm_card_token(int $user_id, int $token_id): ?WC_Payment_Token_CC {
    $token = WC_Payment_Tokens::get($token_id);
    return $token instanceof WC_Payment_Token_CC && (int) $token->get_user_id() === $user_id &&
        $token->get_gateway_id() === 'pm_card' ? $token : null;
}

add_action('woocommerce_account_pm-credit_endpoint', static function () {
    $user_id = get_current_user_id();
    $entries = pm_wallet_entries($user_id);
    $url = wc_get_account_endpoint_url('pm-credit');
    $tokens = WC_Payment_Tokens::get_customer_tokens($user_id, 'pm_card');
    ?>
    <h2>Portafoglio</h2>
    <p>Saldo disponibile: <strong><?php echo wp_kses_post(wc_price(pm_wallet_balance($entries) / 100)); ?></strong></p>
    <?php if ($tokens) : ?>
        <?php $request = wp_generate_uuid4(); ?>
        <form class="saved-address" method="post" action="<?php echo esc_url($url); ?>">
            <?php wp_nonce_field('pm-topup-' . $request); ?>
            <input type="hidden" name="pm_topup_key" value="<?php echo esc_attr($request); ?>">
            <label for="pm-topup-amount">Importo</label>
            <select id="pm-topup-amount" name="pm_topup_amount">
                <?php foreach (pm_wallet_amounts() as $amount) : ?>
                    <option value="<?php echo esc_attr($amount); ?>"><?php echo esc_html(pm_pdf_text(wc_price($amount / 100))); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="pm-topup-card">Carta</label>
            <select id="pm-topup-card" name="pm_topup_card">
                <?php foreach ($tokens as $token) : ?>
                    <option value="<?php echo esc_attr($token->get_id()); ?>"><?php echo esc_html($token->get_display_name()); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button">Ricarica</button>
        </form>
    <?php else : ?>
        <p><a class="text-link" href="<?php echo esc_url(wc_get_account_endpoint_url('add-payment-method')); ?>">Aggiungi una carta</a> per ricaricare il portafoglio.</p>
    <?php endif; ?>
    <?php if ($entries) : ?>
        <h2>Movimenti</h2>
        <table class="shop_table"><thead><tr><th>Data</th><th>Movimento</th><th>Importo</th></tr></thead><tbody>
            <?php foreach (array_reverse($entries, true) as $key => $entry) : ?>
                <tr>
                    <td><?php echo esc_html(wp_date('d/m/Y H:i', $entry['at'])); ?></td>
                    <td><?php echo esc_html(str_starts_with($key, 'debit-') ? 'Acquisto' : (str_starts_with($key, 'credit-') ? 'Storno' : 'Ricarica')); ?></td>
                    <td><?php echo wp_kses_post(wc_price($entry['amount'] / 100)); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table>
    <?php endif; ?>
    <?php
});

add_action('template_redirect', static function () {
    if (!function_exists('is_wc_endpoint_url') || !is_user_logged_in() || !is_wc_endpoint_url('pm-credit') || !isset($_POST['pm_topup_key'])) {
        return;
    }
    $key = sanitize_key(wp_unslash($_POST['pm_topup_key']));
    $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
    $amount = absint($_POST['pm_topup_amount'] ?? 0);
    $card = absint($_POST['pm_topup_card'] ?? 0);
    $user_id = get_current_user_id();
    if (!wp_is_uuid($key) || !wp_verify_nonce($nonce, 'pm-topup-' . $key)) {
        wp_die('Richiesta non valida.', '', ['response' => 403]);
    }
    if (!in_array($amount, pm_wallet_amounts(), true) || !pm_card_token($user_id, $card) || !pm_wallet_apply($user_id, 'topup-' . $key, $amount)) {
        wc_add_notice('Impossibile ricaricare il portafoglio.', 'error');
    } else {
        wc_add_notice('Ricarica aggiunta al portafoglio.', 'success');
    }
    wp_safe_redirect(wc_get_account_endpoint_url('pm-credit'));
    exit;
}, 15);

add_action('woocommerce_order_status_cancelled', static function (int $id, WC_Order $order) {
    if ($order->get_payment_method() !== 'pm_credit' || !$order->get_customer_id()) {
        return;
    }
    $user_id = $order->get_customer_id();
    $debit = 'debit-' . $id;
    $entries = pm_wallet_entries($user_id);
    if (isset($entries[$debit])) {
        pm_wallet_apply($user_id, 'credit-' . $id, -$entries[$debit]['amount'], $debit);
    }
}, 10, 2);