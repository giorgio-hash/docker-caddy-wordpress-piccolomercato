<?php
get_header();
if (is_search()) {
    $heading = 'Risultati per “' . get_search_query(false) . '”';
} elseif (is_category('emporio')) {
    $heading = 'Emporio';
} elseif (is_archive()) {
    $heading = get_the_archive_title();
} else {
    $heading = 'Diario';
}
[$attributes, $references] = pm_canary_markup('headings', 'archivio', wp_strip_all_tags($heading));
?>
<div class="shell listing">
    <h1<?php pm_print_attributes($attributes); ?>><?php echo esc_html(pm_canary_text('headings', 'archivio', wp_strip_all_tags($heading))); ?></h1>
    <?php echo $references; ?>
    <?php if (is_category('emporio')) : ?>
        <nav class="category-nav" aria-label="Categorie dell’emporio">
            <?php
            wp_list_categories([
                'child_of' => get_queried_object_id(),
                'depth' => 1,
                'title_li' => '',
                'show_option_none' => '',
                'style' => 'none',
                'separator' => '',
            ]);
            ?>
        </nav>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('parts/card'); ?>
            <?php endwhile; ?>
        </div>
        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <p>Nessun risultato. Prova con un’altra parola oppure <a class="text-link" href="<?php echo esc_url(pm_catalog_url()); ?>">visita l’emporio</a>.</p>
    <?php endif; ?>
</div>
<?php get_footer(); ?>