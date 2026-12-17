<?php
function pm_review_template(WP_Comment $review, string $channel): ?string {
    $key = '_pm_canary_' . $channel;
    return metadata_exists('comment', $review->comment_ID, $key) ? (string) get_comment_meta($review->comment_ID, $key, true) : null;
}

add_action('add_meta_boxes_comment', function () {
    if (!current_user_can('edit_theme_options')) {
        return;
    }
    add_meta_box('pm-review-canary', 'Canary della recensione', function (WP_Comment $review) {
        wp_nonce_field('pm_review_canary', 'pm_review_nonce');
        foreach (['text' => 'Testo visibile', 'aria' => 'Accessibilità'] as $channel => $label) {
            $saved = pm_review_template($review, $channel);
            $field = 'pm_review_' . $channel;
            ?>
            <p><label><input type="checkbox" name="<?php echo esc_attr($field . '_override'); ?>" value="1"<?php checked($saved !== null); ?>> <?php echo esc_html('Personalizza · ' . $label); ?></label></p>
            <p><label for="<?php echo esc_attr($field); ?>"><?php echo esc_html('Modello · ' . $label); ?></label><br>
            <input id="<?php echo esc_attr($field); ?>" name="<?php echo esc_attr($field); ?>" class="widefat" type="text" value="<?php echo esc_attr($saved ?? ''); ?>"></p>
            <?php
        }
        echo '<p>Usa {canary} e {original}. Un modello personalizzato vuoto disattiva il marcatore per questa recensione.</p>';
    }, 'comment', 'normal');
});

add_action('edit_comment', function (int $id) {
    $nonce = sanitize_text_field(wp_unslash($_POST['pm_review_nonce'] ?? ''));
    if (!current_user_can('edit_theme_options') || !current_user_can('edit_comment', $id) || !wp_verify_nonce($nonce, 'pm_review_canary')) {
        return;
    }
    foreach (['text', 'aria'] as $channel) {
        $field = 'pm_review_' . $channel;
        if (!empty($_POST[$field . '_override'])) {
            update_comment_meta($id, '_pm_canary_' . $channel, sanitize_text_field(wp_unslash($_POST[$field] ?? '')));
        } else {
            delete_comment_meta($id, '_pm_canary_' . $channel);
        }
    }
});

function pm_chat_defaults(): array {
    return [
        ['question' => 'Da dove comincio?', 'reply' => 'Inizia dalla vetrina: ci trovi oggetti per la casa, libri, tecnologia, abbigliamento e pezzi da collezione.'],
        ['question' => 'Ci sono libri e curiosità?', 'reply' => 'Sì. Dai un’occhiata alle categorie Libri e Collezionismo nell’emporio.'],
        ['question' => 'Dove trovo felpe e spille?', 'reply' => 'Le felpe e le magliette sono nella categoria Abbigliamento. Le spille sono nella categoria Collezionismo.'],
    ];
}

function pm_chat_decode($value): array {
    $rows = is_string($value) ? json_decode($value, true) : null;
    if (!is_array($rows)) {
        return [];
    }
    $questions = [];
    foreach (array_slice($rows, 0, 50) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $question = wp_html_excerpt(sanitize_text_field($row['question'] ?? ''), 240);
        $reply = wp_html_excerpt(sanitize_textarea_field($row['reply'] ?? ''), 2000);
        if ($question !== '' && $reply !== '') {
            $questions[] = ['question' => $question, 'reply' => $reply];
        }
    }
    return $questions;
}

function pm_chat_questions(): array {
    $rows = pm_chat_decode(get_theme_mod('pm_chat_questions', wp_json_encode(pm_chat_defaults())));
    return array_map(static fn ($row) => [$row['question'], $row['reply']], $rows);
}

function pm_customize_chat(WP_Customize_Manager $customizer): void {
    $section = 'pm_chat';
    $customizer->add_section($section, ['title' => 'Assistente']);
    foreach ([
        'name' => ['Nome visualizzato', 'Assistente dell’emporio'],
        'intro' => ['Introduzione', 'Scegli una domanda per orientarti nell’emporio.'],
        'fallback' => ['Risposta alle domande libere', 'Non ho una risposta per questa domanda. Prova uno dei suggerimenti.'],
    ] as $key => [$label, $default]) {
        $setting = 'pm_chat_' . $key;
        $customizer->add_setting($setting, ['default' => $default, 'sanitize_callback' => 'sanitize_text_field']);
        $customizer->add_control($setting, ['label' => $label, 'section' => $section, 'type' => 'text']);
    }
    $customizer->add_setting('pm_chat_avatar', ['default' => 0, 'sanitize_callback' => 'pm_customize_media']);
    $customizer->add_control(new WP_Customize_Media_Control($customizer, 'pm_chat_avatar', [
        'label' => 'Avatar',
        'section' => $section,
        'mime_type' => 'image',
    ]));
    $customizer->add_setting('pm_chat_questions', [
        'default' => wp_json_encode(pm_chat_defaults()),
        'sanitize_callback' => static fn ($value) => wp_json_encode(pm_chat_decode($value)),
    ]);
    $customizer->add_control(new class($customizer, 'pm_chat_questions', ['section' => $section]) extends WP_Customize_Control {
        public function render_content() {
            ?>
            <span class="customize-control-title">Domande e risposte</span>
            <div class="pm-chat-rows"></div>
            <button type="button" class="button pm-chat-add">Aggiungi domanda</button>
            <?php
        }
    });
}

add_action('customize_controls_enqueue_scripts', function () {
    wp_enqueue_script('pm-customize', get_theme_file_uri('assets/customizer.js'), ['customize-controls'], wp_get_theme()->get('Version'), true);
});