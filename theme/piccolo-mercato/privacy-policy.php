<?php get_header(); ?>
<div class="shell detail privacy-page">
    <?php while (have_posts()) : the_post(); ?>
        <h1><?php the_title(); ?></h1>
        <?php if (post_password_required()) : ?>
            <?php the_content(); ?>
        <?php else : ?>
            <div class="post-content"><?php the_content(); ?></div>
            <p class="pm-download flex flex-wrap gap-4">
                <a class="button-primary" href="<?php echo esc_url(pm_privacy_pdf_url()); ?>">Apri il PDF ↗</a>
                <a class="text-link" href="<?php echo esc_url(add_query_arg('download', '1', pm_privacy_pdf_url())); ?>">Scarica il PDF</a>
            </p>
            <iframe class="privacy-viewer" title="Informativa privacy in PDF" src="<?php echo esc_url(pm_privacy_pdf_url()); ?>" loading="lazy"></iframe>
        <?php endif; ?>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>