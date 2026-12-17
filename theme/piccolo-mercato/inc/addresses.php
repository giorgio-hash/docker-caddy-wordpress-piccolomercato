<?php
add_filter('woocommerce_get_query_vars', static function (array $vars): array {
    $vars['pm-addresses'] = 'rubrica-indirizzi';
    return $vars;
});

add_filter('woocommerce_account_menu_items', static function (array $items): array {
    $result = [];
    foreach ($items as $key => $label) {
        $result[$key] = $label;
        if ($key === 'edit-address') {
            $result['pm-addresses'] = 'Rubrica indirizzi';
        }
    }
    return $result;
});

function pm_saved_addresses(): array {
    return (array) get_user_meta(get_current_user_id(), '_pm_saved_addresses', true);
}

function pm_address_summary(array $address): string {
    return implode(', ', array_filter([$address['address_1'], $address['postcode'] . ' ' . $address['city'], $address['state']]));
}

function pm_address_fields(): array {
    $country = WC()->countries->get_base_country();
    $fields = WC()->countries->get_address_fields($country, 'shipping_');
    unset($fields['shipping_country']);
    return $fields;
}

add_action('woocommerce_account_pm-addresses_endpoint', function () {
    $addresses = pm_saved_addresses();
    $url = wc_get_account_endpoint_url('pm-addresses');
    ?>
    <h2>Rubrica indirizzi</h2>
    <?php foreach ($addresses as $id => $address) : ?>
        <?php if (!is_array($address)) : continue; endif; ?>
        <div class="saved-address">
            <strong><?php echo esc_html($address['label']); ?></strong>
            <p><?php echo esc_html(pm_address_summary($address)); ?></p>
            <a class="text-link" href="<?php echo esc_url(add_query_arg('modifica', $id, $url)); ?>">Modifica</a>
            <form method="post" action="<?php echo esc_url($url); ?>">
                <?php wp_nonce_field('pm-address-book'); ?>
                <input type="hidden" name="pm_address_id" value="<?php echo esc_attr($id); ?>">
                <button class="button" type="submit" name="pm_address_action" value="delete">Rimuovi</button>
            </form>
        </div>
    <?php endforeach; ?>
    <?php
    $id = sanitize_key(wp_unslash($_GET['modifica'] ?? ''));
    $editing = isset($addresses[$id]) && is_array($addresses[$id]);
    $saved = $editing ? $addresses[$id] : [];
    ?>
    <h2><?php echo $editing ? 'Modifica indirizzo' : 'Aggiungi indirizzo'; ?></h2>
    <form method="post" action="<?php echo esc_url($url); ?>">
        <?php wp_nonce_field('pm-address-book'); ?>
        <input type="hidden" name="pm_address_id" value="<?php echo esc_attr($editing ? $id : ''); ?>">
        <?php
        woocommerce_form_field('pm_address_label', ['type' => 'text', 'label' => 'Nome dell’indirizzo', 'required' => true], $saved['label'] ?? '');
        foreach (pm_address_fields() as $key => $field) {
            $field['country'] = WC()->countries->get_base_country();
            woocommerce_form_field($key, $field, $saved[substr($key, 9)] ?? '');
        }
        ?>
        <button class="button" type="submit" name="pm_address_action" value="save">Salva indirizzo</button>
    </form>
    <?php
});

add_action('woocommerce_before_checkout_form', function () {
    if (!is_user_logged_in()) {
        return;
    }
    $addresses = array_filter(pm_saved_addresses(), 'is_array');
    if (!$addresses) {
        return;
    }
    ?>
    <form class="saved-address pm-checkout-address" method="post" action="<?php echo esc_url(wc_get_checkout_url()); ?>">
        <?php wp_nonce_field('pm-address-book'); ?>
        <label for="pm-address-provider">Usa un indirizzo della rubrica</label>
        <select id="pm-address-provider" name="pm_address_id" required>
            <option value="">Scegli un indirizzo</option>
            <?php foreach ($addresses as $id => $address) : ?>
                <option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($address['label'] . ' — ' . pm_address_summary($address)); ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button" name="pm_address_action" value="apply">Usa indirizzo</button>
    </form>
    <?php
}, 15);

add_action('template_redirect', function () {
    if (!is_user_logged_in() || !function_exists('WC') || !isset($_POST['pm_address_action'])) {
        return;
    }
    $action = sanitize_key(wp_unslash($_POST['pm_address_action']));
    $nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));
    if (!wp_verify_nonce($nonce, 'pm-address-book')) {
        wp_die('Richiesta non valida.', '', ['response' => 403]);
    }
    $id = sanitize_key(wp_unslash($_POST['pm_address_id'] ?? ''));
    $addresses = array_filter(pm_saved_addresses(), 'is_array');
    $account_url = wc_get_account_endpoint_url('pm-addresses');

    if ($action === 'apply' && is_checkout() && isset($addresses[$id])) {
        $address = $addresses[$id];
        unset($address['label']);
        foreach ($address as $key => $value) {
            $setter = 'set_shipping_' . $key;
            if (is_callable([WC()->customer, $setter])) {
                WC()->customer->{$setter}($value);
            }
        }
        WC()->customer->save();
        if (WC()->session) {
            WC()->session->set('pm_alternate_shipping', true);
        }
        wc_add_notice('Indirizzo di spedizione aggiornato.', 'success');
        wp_safe_redirect(wc_get_checkout_url());
        exit;
    }

    if (!is_wc_endpoint_url('pm-addresses')) {
        return;
    }
    if ($action === 'delete' && isset($addresses[$id])) {
        unset($addresses[$id]);
        update_user_meta(get_current_user_id(), '_pm_saved_addresses', $addresses);
        wc_add_notice('Indirizzo rimosso.', 'success');
    } elseif ($action === 'save' && ($id === '' || isset($addresses[$id]))) {
        $address = [
            'label' => sanitize_text_field(wp_unslash($_POST['pm_address_label'] ?? '')),
            'country' => WC()->countries->get_base_country(),
        ];
        foreach (pm_address_fields() as $key => $field) {
            $value = sanitize_text_field(wp_unslash($_POST[$key] ?? ''));
            if (!empty($field['required']) && $value === '') {
                wc_add_notice(sprintf('Compila il campo «%s».', $field['label']), 'error');
            }
            $address[substr($key, 9)] = $value;
        }
        if ($address['label'] === '') {
            wc_add_notice('Assegna un nome all’indirizzo.', 'error');
        }
        if ($id === '' && count($addresses) >= 20) {
            wc_add_notice('La rubrica contiene già venti indirizzi.', 'error');
        }
        if (wc_notice_count('error') === 0) {
            $addresses[$id ?: wp_generate_uuid4()] = $address;
            update_user_meta(get_current_user_id(), '_pm_saved_addresses', $addresses);
            wc_add_notice('Indirizzo salvato.', 'success');
        }
    }
    wp_safe_redirect($account_url);
    exit;
}, 15);

add_filter('woocommerce_ship_to_different_address_checked', static function ($checked) {
    return WC()->session && WC()->session->get('pm_alternate_shipping') ? 1 : $checked;
});

add_action('woocommerce_checkout_order_processed', static function () {
    if (WC()->session) {
        WC()->session->__unset('pm_alternate_shipping');
    }
});