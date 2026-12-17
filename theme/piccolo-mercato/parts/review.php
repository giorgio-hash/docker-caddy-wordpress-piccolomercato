<?php
$review = $args['review'];

$name = get_comment_author($review);
$scope = 'recensione-' . $review->comment_ID;
[$attributes, $references] = pm_canary_markup('reviews', $scope, 'Recensione di ' . $name, '', pm_review_template($review, 'aria'));
?>
<article class="review-card" id="comment-<?php echo esc_attr($review->comment_ID); ?>"<?php pm_print_attributes($attributes); ?>>
    <?php echo $references; ?>
    <div class="review-author"><?php echo esc_html($name); ?></div>

    <blockquote><?php echo esc_html(pm_canary_value('reviews', $scope, 'text', wp_strip_all_tags($review->comment_content), 'text', pm_review_template($review, 'text'))); ?></blockquote>
    <?php if (is_front_page()) : ?>
        <a class="text-link" href="<?php echo esc_url(get_comment_link($review)); ?>"><?php echo esc_html(get_the_title($review->comment_post_ID)); ?></a>
    <?php endif; ?>
</article>