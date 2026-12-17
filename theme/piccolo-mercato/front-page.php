<?php get_header(); ?>
<div class="shell home-content">
    <section class="hero">
        <div class="hero-copy">
            <?php
            $heading = get_bloginfo('description') ?: 'Una seconda occhiata';
            [$attributes, $references] = pm_canary_markup('headings', 'copertina', $heading);
            ?>
            <h1<?php pm_print_attributes($attributes); ?>><?php echo esc_html(pm_canary_text('headings', 'copertina', $heading)); ?></h1>
            <?php echo $references; ?>
            <?php if (is_page() && have_posts()) : ?>
                <?php the_post(); ?>
                <div class="hero-intro"><?php the_content(); ?></div>
            <?php endif; ?>
            <?php if ($notice = get_theme_mod('pm_notice')) : ?>
                <p class="hero-notice"><?php echo esc_html($notice); ?></p>
            <?php endif; ?>
            <div class="hero-actions flex flex-wrap items-center gap-5">
                <a class="button-primary" href="<?php echo esc_url(pm_catalog_url()); ?>">Esplora l’emporio <span aria-hidden="true">↗</span></a>
                <?php if ($about = pm_page_url('chi-siamo')) : ?>
                    <a class="text-link" href="<?php echo esc_url($about); ?>">Chi siamo</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $hero = absint(get_theme_mod('pm_hero_image'));
        if ($hero) {
            echo wp_get_attachment_image($hero, 'large', false, ['class' => 'hero-image', 'fetchpriority' => 'high', 'loading' => 'eager']);
        }
        ?>
    </section>
    <?php
    $catalog_args = class_exists('WooCommerce') ? ['post_type' => 'product', 'post_status' => 'publish', 'tax_query' => [[
        'taxonomy' => 'product_visibility',
        'field' => 'name',
        'terms' => array_values(array_filter(['exclude-from-catalog', get_option('woocommerce_hide_out_of_stock_items') === 'yes' ? 'outofstock' : ''])),
        'operator' => 'NOT IN',
    ]]] : ['category_name' => 'emporio'];
    $objects = new WP_Query($catalog_args + ['posts_per_page' => 6, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
    if ($objects->have_posts()) :
        ?>
        <section class="home-section" aria-labelledby="in-vetrina">
            <div class="section-title">
                <h2 id="in-vetrina">In vetrina</h2>
                <a class="text-link" href="<?php echo esc_url(pm_catalog_url()); ?>">Tutti gli oggetti <span aria-hidden="true">↗</span></a>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php while ($objects->have_posts()) : $objects->the_post(); ?>
                    <?php get_template_part('parts/card'); ?>
                <?php endwhile; ?>
            </div>
        </section>
    <?php endif; wp_reset_postdata(); ?>

    <?php
    $reviews = get_comments([
        'status' => 'approve',
        'type__in' => ['comment', 'review'],
        'post_status' => 'publish',
        'meta_key' => '_pm_home_review',
        'meta_value' => '1',
        'number' => 3,
    ]);
    if ($reviews) :
        ?>
        <section class="home-section" aria-labelledby="dalla-community">
            <div class="section-title"><h2 id="dalla-community">Recensioni della vetrina</h2></div>
            <div class="grid gap-5 md:grid-cols-3"><?php pm_review_list($reviews); ?></div>
        </section>
    <?php endif; ?>

    <?php
    $gallery = array_filter(array_map(static fn ($slot) => absint(get_theme_mod('pm_gallery_' . $slot)), range(1, 4)));
    if ($gallery) :
        ?>
        <section class="home-section" aria-labelledby="gallery-title">
            <div class="section-title"><h2 id="gallery-title">Dall’emporio</h2></div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($gallery as $attachment) : ?>
                    <?php echo wp_get_attachment_image($attachment, 'medium_large', false, ['class' => 'gallery-image', 'loading' => 'lazy']); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php
    $journal = new WP_Query(['category_name' => 'diario', 'posts_per_page' => 2, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
    if ($journal->have_posts()) :
        ?>
        <section class="home-section" aria-labelledby="diario">
            <div class="section-title"><h2 id="diario">Dal diario</h2></div>
            <div class="grid gap-5 sm:grid-cols-2">
                <?php while ($journal->have_posts()) : $journal->the_post(); ?>
                    <?php get_template_part('parts/card'); ?>
                <?php endwhile; ?>
            </div>
        </section>
    <?php endif; wp_reset_postdata(); ?>
</div>
<?php get_footer(); ?>