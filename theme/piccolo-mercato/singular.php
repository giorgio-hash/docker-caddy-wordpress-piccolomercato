<?php get_header(); ?>
<div class="shell detail">
    <?php while (have_posts()) : the_post(); ?>
        <?php
        $title = get_the_title();
        $scope = 'pagina-' . get_the_ID();
        [$attributes, $references] = pm_canary_markup('headings', $scope, $title);
        ?>
        <article <?php post_class('detail-article'); ?>>
            <?php if (is_single()) : ?>
                <a class="text-link back-link" href="<?php echo esc_url(pm_catalog_url()); ?>">← Torna all’emporio</a>
            <?php endif; ?>
            <h1<?php pm_print_attributes($attributes); ?>><?php echo esc_html(pm_canary_text('headings', $scope, $title)); ?></h1>
            <?php echo $references; ?>
            <?php if (is_single() && has_post_thumbnail()) : ?>
                <div class="detail-image"><?php the_post_thumbnail('large'); ?></div>
            <?php endif; ?>
            <div class="post-content"><?php the_content(); ?></div>
            <?php if (is_page('contatti') && ($email = sanitize_email(get_theme_mod('pm_contact_email', '')))) : ?>
                <p><a class="text-link" href="<?php echo esc_url('mailto:' . $email); ?>"><?php echo esc_html($email); ?></a></p>
            <?php endif; ?>
        </article>
        <?php if (is_single() && (comments_open() || get_comments_number())) : comments_template(); endif; ?>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>