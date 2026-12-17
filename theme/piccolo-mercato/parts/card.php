<?php
$id = get_the_ID();
$title = get_the_title() ?: 'Senza titolo';
$scope = 'scheda-' . $id;
[$attributes, $references] = pm_canary_markup('cards', $scope, $title);
?>
<article <?php post_class('object-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="card-image"><?php the_post_thumbnail('medium_large', ['loading' => 'lazy']); ?></div>
    <?php endif; ?>
    <div class="card-copy">
        <span class="card-category"><?php echo esc_html(pm_card_category($id)); ?></span>
        <h3><a href="<?php the_permalink(); ?>"<?php pm_print_attributes($attributes); ?>><?php echo esc_html(pm_canary_text('cards', $scope, $title)); ?></a></h3>
        <?php echo $references; ?>
        <p><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p>
        <?php if (get_post_type($id) === 'product' && ($product = wc_get_product($id))) : ?>
            <p class="card-price"><?php echo wp_kses_post($product->get_price_html()); ?></p>
        <?php endif; ?>
    </div>
</article>