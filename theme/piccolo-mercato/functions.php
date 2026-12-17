<?php
if (!defined('ABSPATH')) {
    exit;
}

require get_theme_file_path('inc/customizer.php');
require get_theme_file_path('inc/canary.php');
require get_theme_file_path('inc/content.php');
require get_theme_file_path('inc/shop.php');
require get_theme_file_path('inc/addresses.php');
require get_theme_file_path('inc/payments.php');
require get_theme_file_path('inc/pdf.php');

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['width' => 80, 'height' => 80, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => 'Menu principale', 'footer' => 'Link del piè di pagina']);
});

add_action('wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get('Version');
    wp_enqueue_style('pm-theme', get_theme_file_uri('assets/theme.css'), [], $version);
    if (is_page_template('chat.php')) {
        wp_enqueue_script('pm-chat', get_theme_file_uri('assets/chat.js'), [], $version, ['in_footer' => true]);
    }
}, 30);

add_filter('body_class', static function (array $classes): array {
    $palette = get_theme_mod('pm_palette', 'oliva');
    if (isset(pm_palettes()[$palette])) {
        $classes[] = 'pm-palette-' . $palette;
    }
    return $classes;
});

function pm_catalog_url(): string {
    if (function_exists('wc_get_page_permalink')) {
        return wc_get_page_permalink('shop');
    }

    $catalog = get_category_by_slug('emporio');
    return $catalog ? get_category_link($catalog) : home_url('/?s=');
}

function pm_page_url(string $slug): string {
    $page = get_page_by_path($slug);
    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}

function pm_review_list(array $reviews): void {
    foreach ($reviews as $review) {
        get_template_part('parts/review', null, ['review' => $review]);
    }
}

function pm_card_category(int $post_id): string {
    if (get_post_type($post_id) === 'product') {
        $terms = get_the_terms($post_id, 'product_cat');
        return is_array($terms) ? $terms[0]->name : 'Emporio';
    }

    foreach (get_the_category($post_id) as $category) {
        if (!in_array($category->slug, ['emporio', 'diario'], true)) {
            return $category->name;
        }
    }

    return has_category('diario', $post_id) ? 'Diario' : 'Emporio';
}