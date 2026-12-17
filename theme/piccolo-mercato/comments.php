<?php
if (post_password_required()) {
    return;
}
?>
<section class="comments-section" aria-labelledby="recensioni">
    <h2 id="recensioni">Recensioni</h2>
    <?php if (have_comments()) : ?>
        <div class="grid gap-5"><?php pm_review_list($wp_query->comments); ?></div>
        <?php the_comments_pagination(); ?>
    <?php endif; ?>
    <?php if (comments_open()) : ?>
        <?php comment_form(['title_reply' => 'Scrivi una recensione', 'label_submit' => 'Invia recensione']); ?>
    <?php endif; ?>
</section>