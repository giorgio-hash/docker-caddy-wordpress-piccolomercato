<?php
$search_id = wp_unique_id('pm-search-');
[$attributes, $references] = pm_canary_markup('search', 'ricerca', 'Cerca nell’emporio');
$placeholder = pm_canary_value('search', 'ricerca', 'placeholder', 'Cerca oggetti…', 'search');
?>
<form class="search-form" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="sr-only" for="<?php echo esc_attr($search_id); ?>">Cerca nell’emporio</label>
    <input id="<?php echo esc_attr($search_id); ?>" type="search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" required<?php pm_print_attributes($attributes); ?>>
    <?php echo $references; ?>
    <button aria-label="Avvia la ricerca"><span class="search-icon" aria-hidden="true"></span></button>
</form>