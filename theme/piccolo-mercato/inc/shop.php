<?php
add_action('after_setup_theme', function () {
    add_theme_support('woocommerce', ['product_grid' => ['default_columns' => 3, 'min_columns' => 2, 'max_columns' => 4]]);
    add_theme_support('wc-product-gallery-lightbox');
});

add_action('wp', function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
    remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
    remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    add_action('woocommerce_before_main_content', static function () {
        echo '<div class="shell shop-layout">';
    }, 10);
    add_action('woocommerce_after_main_content', static function () {
        echo '</div>';
    }, 10);

    remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
    add_action('woocommerce_shop_loop_item_title', static function () {
        $title = get_the_title();
        $scope = 'scheda-' . get_the_ID();
        [$attributes, $references] = pm_canary_markup('cards', $scope, $title);
        echo '<h2 class="woocommerce-loop-product__title"';
        pm_print_attributes($attributes);
        echo '>' . esc_html(pm_canary_text('cards', $scope, $title)) . '</h2>' . $references;
    }, 10);

    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
    add_action('woocommerce_single_product_summary', static function () {
        $title = get_the_title();
        $scope = 'oggetto-' . get_the_ID();
        [$attributes, $references] = pm_canary_markup('headings', $scope, $title);
        echo '<h1 class="product_title entry-title"';
        pm_print_attributes($attributes);
        echo '>' . esc_html(pm_canary_text('headings', $scope, $title)) . '</h1>' . $references;
    }, 5);

    remove_action('woocommerce_review_comment_text', 'woocommerce_review_display_comment_text', 10);
    add_action('woocommerce_review_comment_text', static function ($comment) {
        $scope = 'recensione-' . $comment->comment_ID;
        [$attributes, $references] = pm_canary_markup('reviews', $scope, 'Recensione di ' . get_comment_author($comment), '', pm_review_template($comment, 'aria'));
        echo '<div class="description"';
        pm_print_attributes($attributes);
        echo '>';
        comment_text($comment);
        $marker = pm_canary_value('reviews', $scope, 'text', '', 'text', pm_review_template($comment, 'text'));
        if ($marker !== '') {
            echo '<span class="pm-review-marker">' . esc_html($marker) . '</span>';
        }
        echo '</div>' . $references;
    }, 10);
});

add_filter('woocommerce_product_review_comment_form_args', function (array $form): array {
    $label = 'La tua recensione';
    $scope = 'campo-recensione';
    $placeholder = pm_canary_value('reviews', $scope, 'placeholder', 'Scrivi la tua recensione…', 'review');
    [$attributes, $references] = pm_canary_markup('reviews', $scope, $label, 'comment-label');
    ob_start();
    ?>
    <p class="comment-form-comment">
        <label id="comment-label" for="comment"><?php echo esc_html(pm_canary_text('reviews', $scope, $label)); ?> <span aria-hidden="true">*</span></label>
        <textarea id="comment" name="comment" cols="45" rows="6" required placeholder="<?php echo esc_attr($placeholder); ?>"<?php pm_print_attributes($attributes); ?>></textarea>
        <?php echo $references; ?>
    </p>
    <?php
    $form['comment_field'] = ob_get_clean();
    return $form;
});

add_filter('woocommerce_form_field_args', function (array $args, string $key): array {
    if (!is_checkout() || empty($args['label']) || !in_array($args['type'], ['text', 'email', 'tel', 'textarea'], true)) {
        return $args;
    }

    $scope = 'checkout-' . $key;
    $label = wp_strip_all_tags($args['label']);
    $args['label'] = pm_canary_text('checkout', $scope, $label);
    $args['placeholder'] = pm_canary_value('checkout', $scope, 'placeholder', $args['placeholder'] ?? '', 'checkout');
    $name = pm_canary_value('checkout', $scope, 'label', $label, 'aria');
    $description = pm_canary_value('checkout', $scope, 'description', '', 'aria');
    if ($name !== $label) {
        $args['custom_attributes']['aria-label'] = $name;
    }
    if ($description !== '') {
        $args['custom_attributes']['aria-description'] = $description;
    }
    return $args;
}, 10, 2);

add_action('woocommerce_guest_session_to_user_id', static function () {
    // Defer product lookups until WooCommerce loads the migrated cart.
    add_action('woocommerce_load_cart_from_session', 'pm_merge_guest_cart_quantities');
}, 10, 0);

function pm_merge_guest_cart_quantities(): void {
    remove_action('woocommerce_load_cart_from_session', 'pm_merge_guest_cart_quantities');
    if (!apply_filters('woocommerce_persistent_cart_enabled', true)) {
        return;
    }

    $session = WC()->session;
    $guest_cart = $session->get('cart');
    $user_id = get_current_user_id();
    $saved = get_user_meta($user_id, '_woocommerce_persistent_cart_' . get_current_blog_id(), true);
    if (!is_array($guest_cart) || !is_array($saved['cart'] ?? null)) {
        return;
    }

    foreach (array_intersect_key($guest_cart, $saved['cart']) as $key => $guest_item) {
        $saved_item = $saved['cart'][$key];
        $saved_quantity = $saved_item['quantity'] ?? 0;
        if ($saved_quantity <= 0 || empty($guest_item['quantity'])) {
            continue;
        }

        $product = wc_get_product(($guest_item['variation_id'] ?? 0) ?: $guest_item['product_id']);
        if (!$product || !$product->is_in_stock()) {
            continue;
        }
        if (!empty($saved_item['data_hash']) && !hash_equals($saved_item['data_hash'], wc_get_cart_item_data_hash($product))) {
            continue;
        }

        $quantity = wc_stock_amount($guest_item['quantity'] + $saved_quantity);
        $maximum = $product->get_max_purchase_quantity();
        if ($maximum > 0 && $quantity > $maximum) {
            $quantity = $maximum;
            wc_add_notice(sprintf(
                'La quantità di «%s» è stata limitata a %s in base alla disponibilità.',
                esc_html($product->get_name()),
                esc_html($maximum)
            ), 'notice');
        }

        $guest_cart[$key]['quantity'] = $quantity;
    }

    // WooCommerce keeps unique lines, recalculates totals and persists the merged cart.
    update_user_meta($user_id, '_woocommerce_load_saved_cart_after_login', 1);
    $session->set('cart', $guest_cart);
}

function pm_receipt_is_available(WC_Order $order): bool {
    return !$order->has_status(['pending', 'failed', 'cancelled', 'checkout-draft', 'trash']);
}

function pm_receipt_link(int $order_id): void {
    $order = wc_get_order($order_id);
    if (!$order || !pm_receipt_is_available($order)) {
        return;
    }

    if (!$order->get_customer_id()) {
        if (!WC()->session || !doing_action('woocommerce_thankyou')) {
            return;
        }
        $allowed = WC()->session->get('pm_receipt_orders', []);
        $allowed[] = $order_id;
        WC()->session->set('pm_receipt_orders', array_slice(array_unique($allowed), -10));
    }

    $url = add_query_arg([
        'pm_receipt' => $order_id,
        '_wpnonce' => wp_create_nonce('pm_receipt_' . $order_id),
    ], home_url('/'));
    echo '<p class="pm-download"><a class="button-primary" href="' . esc_url($url) . '">Scarica la ricevuta PDF <span aria-hidden="true">↓</span></a></p>';
}
add_action('woocommerce_thankyou', 'pm_receipt_link', 20);
add_action('woocommerce_view_order', 'pm_receipt_link', 20);

add_filter('woocommerce_my_account_my_orders_actions', function (array $actions, WC_Order $order): array {
    if (pm_receipt_is_available($order)) {
        $id = $order->get_id();
        $actions['pm-receipt'] = [
            'url' => add_query_arg(['pm_receipt' => $id, '_wpnonce' => wp_create_nonce('pm_receipt_' . $id)], home_url('/')),
            'name' => 'Ricevuta PDF',
        ];
    }
    return $actions;
}, 10, 2);