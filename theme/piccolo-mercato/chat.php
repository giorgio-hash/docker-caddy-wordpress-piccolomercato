<?php
/* Template Name: Assistente dell’emporio */
get_header();

$questions = pm_chat_questions();
$heading = get_theme_mod('pm_chat_name', 'Assistente dell’emporio');
$intro = get_theme_mod('pm_chat_intro', 'Scegli una domanda per orientarti nell’emporio.');
$fallback = get_theme_mod('pm_chat_fallback', 'Non ho una risposta per questa domanda. Prova uno dei suggerimenti.');
[$heading_attributes, $heading_references] = pm_canary_markup('chat', 'assistente', $heading);
[$input_attributes, $input_references] = pm_canary_markup('chat', 'messaggio', 'Scrivi un messaggio', 'pm-chat-label');
$error = pm_canary_value('chat', 'messaggio', 'errormessage', 'Scrivi una domanda prima di inviarla.', 'aria');
$placeholder = pm_canary_value('chat', 'messaggio', 'placeholder', 'Scrivi una domanda…', 'chat');
?>
<div class="shell chat-page">
    <section class="chat-panel" data-fallback="<?php echo esc_attr($fallback); ?>" data-speaker="<?php echo esc_attr($heading); ?>">
        <?php if ($avatar = absint(get_theme_mod('pm_chat_avatar'))) : ?>
            <?php echo wp_get_attachment_image($avatar, [64, 64], false, ['alt' => '', 'class' => 'chat-avatar']); ?>
        <?php endif; ?>
        <h1<?php pm_print_attributes($heading_attributes); ?>><?php echo esc_html(pm_canary_text('chat', 'assistente', $heading)); ?></h1>
        <?php echo $heading_references; ?>
        <p><?php echo esc_html($intro); ?></p>
        <div class="chat-suggestions flex flex-wrap gap-3">
            <?php foreach ($questions as $index => [$question, $reply]) : ?>
                <?php [$attributes, $references] = pm_canary_markup('chat', 'suggerimento-' . ($index + 1), $question); ?>
                <button type="button" class="chat-suggestion" data-question="<?php echo esc_attr($question); ?>" data-reply="<?php echo esc_attr($reply); ?>"<?php pm_print_attributes($attributes); ?>><?php echo esc_html(pm_canary_text('chat', 'suggerimento-' . ($index + 1), $question)); ?></button>
                <?php echo $references; ?>
            <?php endforeach; ?>
        </div>
        <div class="chat-log" role="log" aria-label="Conversazione" aria-live="polite"></div>
        <div class="chat-actions" hidden>
            <div class="chat-entry">
                <label id="pm-chat-label" class="sr-only" for="pm-chat-message">Scrivi un messaggio</label>
                <input id="pm-chat-message" autocomplete="off" maxlength="400" placeholder="<?php echo esc_attr($placeholder); ?>"<?php pm_print_attributes($input_attributes); ?>>
                <?php echo $input_references; ?>
                <button type="button" class="button-primary" id="pm-chat-send">Invia</button>
            </div>
            <p id="pm-chat-error" class="chat-error" role="alert" hidden><?php echo esc_html($error); ?></p>
            <button type="button" class="text-link chat-clear" hidden>Nuova conversazione</button>
        </div>
        <noscript><p>Attiva JavaScript per provare le risposte dimostrative.</p></noscript>
    </section>
</div>
<?php get_footer(); ?>