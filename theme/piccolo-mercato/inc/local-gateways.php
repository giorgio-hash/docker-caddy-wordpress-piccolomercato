<?php
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local') {
    exit;
}

abstract class PM_Account_Gateway extends WC_Payment_Gateway {
    protected function configure(string $id, string $title, string $description): void {
        $this->id = $id;
        $this->method_title = $title;
        $this->method_description = $description;
        $this->has_fields = true;
        $this->form_fields = [
            'enabled' => ['title' => 'Disponibilità', 'type' => 'checkbox', 'label' => 'Abilita in Local', 'default' => 'yes'],
        ];
        $this->init_settings();
        $this->title = $title;
        $this->description = $description;
        $this->enabled = $this->get_option('enabled', 'yes');
        add_action('woocommerce_update_options_payment_gateways_' . $id, [$this, 'process_admin_options']);
    }

    public function is_available() {
        return is_user_logged_in() && parent::is_available();
    }

    protected function finish(WC_Order $order, string $reference): array {
        if (!$order->is_paid()) {
            $order->payment_complete($reference);
        }
        WC()->cart->empty_cart();
        return ['result' => 'success', 'redirect' => $this->get_return_url($order)];
    }

    protected function unavailable(string $message): array {
        wc_add_notice($message, 'error');
        return ['result' => 'failure'];
    }
}

final class PM_Card_Gateway extends PM_Account_Gateway {
    private const PROFILES = ['visa' => '0148', 'mastercard' => '0262'];

    public function __construct() {
        $this->configure('pm_card', 'Carta', 'Seleziona una carta dai metodi del tuo account.');
        $this->supports = ['products', 'tokenization', 'add_payment_method'];
    }

    public function is_available() {
        return parent::is_available() && (is_add_payment_method_page() || (bool) $this->get_tokens());
    }

    public function payment_fields() {
        if (is_add_payment_method_page()) {
            echo '<label for="pm-card-profile">Carta</label> <select id="pm-card-profile" name="pm_card_profile" required>';
            foreach (self::PROFILES as $type => $ending) {
                echo '<option value="' . esc_attr($type) . '">' . esc_html(ucfirst($type) . ' •••• ' . $ending) . '</option>';
            }
            echo '</select>';
            return;
        }
        echo '<p>' . esc_html($this->description) . '</p>';
        foreach (array_values($this->get_tokens()) as $index => $token) {
            $id = 'pm-card-' . $token->get_id();
            printf('<p><input type="radio" name="pm_card_token" id="%1$s" value="%2$s"%3$s> <label for="%1$s">%4$s</label></p>',
                esc_attr($id), esc_attr($token->get_id()), checked($index, 0, false), esc_html($token->get_display_name()));
        }
    }

    public function add_payment_method() {
        $user_id = get_current_user_id();
        $profile = sanitize_key(wp_unslash($_POST['pm_card_profile'] ?? ''));
        if (!$user_id || !isset(self::PROFILES[$profile])) {
            return $this->unavailable('Scegli una carta disponibile.');
        }
        foreach ($this->get_tokens() as $existing) {
            if ($existing->get_card_type() === $profile) {
                return ['result' => 'success', 'redirect' => wc_get_account_endpoint_url('payment-methods')];
            }
        }
        $token = new WC_Payment_Token_CC();
        $token->set_gateway_id($this->id);
        $token->set_token(wp_generate_uuid4());
        $token->set_card_type($profile);
        $token->set_last4(self::PROFILES[$profile]);
        $token->set_expiry_month('12');
        $token->set_expiry_year((string) (wp_date('Y') + 5));
        $token->set_user_id($user_id);
        if (!$token->save()) {
            return $this->unavailable('Impossibile aggiungere la carta.');
        }
        return ['result' => 'success', 'redirect' => wc_get_account_endpoint_url('payment-methods')];
    }

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        $token = pm_card_token(get_current_user_id(), absint($_POST['pm_card_token'] ?? 0));
        if (!$order || $order->get_customer_id() !== get_current_user_id() || !$token) {
            return $this->unavailable('Scegli una carta dal tuo account.');
        }
        $order->add_payment_token($token);
        return $this->finish($order, 'PM-CARD-' . $order->get_id());
    }
}

final class PM_Credit_Gateway extends PM_Account_Gateway {
    public function __construct() {
        $this->configure('pm_credit', 'Portafoglio', 'Paga l’ordine con il saldo del tuo portafoglio.');
        $this->supports = ['products'];
    }

    public function is_available() {
        if (!parent::is_available() || is_add_payment_method_page()) {
            return false;
        }
        $balance = pm_wallet_balance(pm_wallet_entries(get_current_user_id()));
        return $balance > 0;
    }

    public function payment_fields() {
        echo '<p>' . esc_html($this->description) . ' <strong>' .
            wp_kses_post(wc_price(pm_wallet_balance(pm_wallet_entries(get_current_user_id())) / 100)) . '</strong></p>';
    }

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        $user_id = get_current_user_id();
        if (!$order || !$user_id || $order->get_customer_id() !== $user_id || $order->get_currency() !== 'EUR') {
            return $this->unavailable('Portafoglio non disponibile per questo ordine.');
        }
        $cents = (int) round((float) $order->get_total() * 100);
        if (!pm_wallet_apply($user_id, 'debit-' . $order->get_id(), -$cents)) {
            return $this->unavailable('Saldo insufficiente. Ricarica il portafoglio o scegli un altro metodo.');
        }
        return $this->finish($order, 'PM-WALLET-' . $order->get_id());
    }
}