</main>
<footer class="site-footer">
    <div class="shell flex flex-wrap items-center justify-between gap-5">
        <a class="footer-brand" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
        <div class="flex flex-wrap gap-5">
            <?php if ($privacy = get_privacy_policy_url()) : ?>
                <a href="<?php echo esc_url($privacy); ?>">Privacy</a>
            <?php endif; ?>
            <?php if ($track = pm_page_url('traccia-ordine')) : ?>
                <a href="<?php echo esc_url($track); ?>">Traccia ordine</a>
            <?php endif; ?>
        </div>
        <?php if (has_nav_menu('footer')) : ?>
            <nav aria-label="Link del piè di pagina">
                <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'depth' => 1, 'menu_class' => 'flex flex-wrap gap-4']); ?>
            </nav>
        <?php endif; ?>
        <?php if ($contact = pm_page_url('contatti')) : ?>
            <a href="<?php echo esc_url($contact); ?>">Contatti</a>
        <?php endif; ?>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>