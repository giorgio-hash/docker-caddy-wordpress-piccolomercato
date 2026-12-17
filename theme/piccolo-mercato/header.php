<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenuto">Vai al contenuto</a>
<header class="site-header">
    <div class="shell header-layout">
        <?php
        $name = get_bloginfo('name');
        [$attributes, $references] = pm_canary_markup('navigation', 'home', $name);
        ?>
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"<?php pm_print_attributes($attributes); ?>>
            <?php
            $logo = absint(get_theme_mod('custom_logo'));
            if ($logo) {
                echo wp_get_attachment_image($logo, [80, 80], false, ['alt' => '', 'class' => 'brand-logo']);
            }
            ?>
            <span><?php echo esc_html(pm_canary_text('navigation', 'home', $name)); ?></span>
        </a>
        <?php echo $references; ?>
        <nav class="site-nav" aria-label="Menu principale">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'fallback_cb' => false, 'depth' => 1]); ?>
        </nav>
        <?php get_search_form(); ?>
        <?php if (function_exists('wc_get_cart_url')) : ?>
            <div class="shop-nav flex flex-wrap items-center gap-3">
                <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Account</a>
                <a class="cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>">Carrello</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<main id="contenuto" tabindex="-1">