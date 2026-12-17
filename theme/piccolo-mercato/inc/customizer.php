<?php
function pm_canary_channels(): array {
    return [
        'text' => 'Testo visibile',
        'placeholder' => 'Segnaposto',
        'label' => 'Etichetta accessibile',
        'labelledby' => 'Riferimento all’etichetta',
        'description' => 'Descrizione accessibile',
        'details' => 'Dettagli accessibili',
        'detailsby' => 'Riferimento ai dettagli',
        'errormessage' => 'Messaggio di errore',
    ];
}

function pm_canary_areas(): array {
    return [
        'navigation' => 'Navigazione',
        'headings' => 'Titoli',
        'search' => 'Ricerca',
        'cards' => 'Schede',
        'reviews' => 'Recensioni',
        'chat' => 'Chat e suggerimenti',
        'checkout' => 'Campi di acquisto',
    ];
}

function pm_palettes(): array {
    return ['oliva' => 'Oliva', 'indaco' => 'Indaco', 'terra' => 'Terra'];
}

function pm_customize_checkbox($value): bool {
    return in_array($value, [true, 1, '1'], true);
}

function pm_customize_media($value): int {
    $attachment = absint($value);
    return wp_attachment_is_image($attachment) ? $attachment : 0;
}

add_action('customize_register', function (WP_Customize_Manager $customizer) {
    $customizer->add_section('pm_home', ['title' => 'Copertina e colori']);
    $customizer->add_setting('pm_palette', [
        'default' => 'oliva',
        'sanitize_callback' => static function ($value): string {
            return is_string($value) && isset(pm_palettes()[$value]) ? $value : 'oliva';
        },
    ]);
    $customizer->add_control('pm_palette', ['label' => 'Palette', 'section' => 'pm_home', 'type' => 'select', 'choices' => pm_palettes()]);
    $customizer->add_setting('pm_hero_image', ['default' => 0, 'sanitize_callback' => 'pm_customize_media']);
    $customizer->add_control(new WP_Customize_Media_Control($customizer, 'pm_hero_image', [
        'label' => 'Immagine di copertina',
        'section' => 'pm_home',
        'mime_type' => 'image',
    ]));

    $customizer->add_section('pm_contact', ['title' => 'Contatti']);
    $customizer->add_setting('pm_contact_email', ['default' => '', 'sanitize_callback' => 'sanitize_email']);
    $customizer->add_control('pm_contact_email', [
        'label' => 'Indirizzo pubblico',
        'section' => 'pm_contact',
        'type' => 'email',
    ]);

    $customizer->add_setting('pm_notice', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
    $customizer->add_control('pm_notice', ['label' => 'Avviso nella copertina', 'section' => 'pm_home', 'type' => 'text']);
    for ($index = 1; $index <= 4; $index++) {
        $setting = 'pm_gallery_' . $index;
        $customizer->add_setting($setting, ['default' => 0, 'sanitize_callback' => 'pm_customize_media']);
        $customizer->add_control(new WP_Customize_Media_Control($customizer, $setting, [
            'label' => 'Immagine galleria ' . $index,
            'section' => 'pm_home',
            'mime_type' => 'image',
        ]));
    }
    pm_customize_chat($customizer);

    $section = 'pm_canaries';
    $customizer->add_section($section, [
        'title' => 'Canary',
        'description' => 'Marcatori per le prove di visualizzazione e accessibilità. Le modifiche pubblicate valgono per tutto il sito.',
    ]);
    $modes = ['off' => 'Disattivate', 'all' => 'Tutti i canali', 'custom' => 'Selezione per canale'] + pm_canary_channels();
    $customizer->add_setting('pm_canary_mode', [
        'default' => 'off',
        'sanitize_callback' => static function ($value) use ($modes): string {
            return is_string($value) && isset($modes[$value]) ? $value : 'off';
        },
    ]);
    $customizer->add_control('pm_canary_mode', [
        'label' => 'Modalità',
        'section' => $section,
        'type' => 'select',
        'choices' => $modes,
    ]);

    $is_custom_mode = static function (WP_Customize_Control $control): bool {
        return $control->manager->get_setting('pm_canary_mode')->value() === 'custom';
    };

    foreach (pm_canary_channels() as $key => $label) {
        $setting = 'pm_canary_channel_' . $key;
        $customizer->add_setting($setting, ['default' => false, 'sanitize_callback' => 'pm_customize_checkbox']);
        $customizer->add_control($setting, [
            'label' => $label,
            'section' => $section,
            'type' => 'checkbox',
            'active_callback' => $is_custom_mode,
        ]);
    }

    foreach (pm_canary_areas() as $key => $label) {
        $setting = 'pm_canary_area_' . $key;
        $customizer->add_setting($setting, ['default' => true, 'sanitize_callback' => 'pm_customize_checkbox']);
        $customizer->add_control($setting, [
            'label' => 'Area · ' . $label,
            'section' => $section,
            'type' => 'checkbox',
            'active_callback' => static fn (WP_Customize_Control $control): bool => !$is_custom_mode($control),
        ]);
    }

    $customizer->add_setting('pm_canary_prefix', [
        'default' => 'SPAX',
        'sanitize_callback' => static function ($value): string {
            $prefix = preg_replace('/[^A-Za-z0-9-]/', '', sanitize_text_field($value));
            return $prefix !== '' ? substr($prefix, 0, 24) : 'SPAX';
        },
    ]);
    $customizer->add_control('pm_canary_prefix', ['label' => 'Prefisso del marcatore', 'section' => $section, 'type' => 'text']);

    $area_labels = pm_canary_areas();
    foreach (pm_canary_models() as $key => $model) {
        $setting = 'pm_canary_template_' . $key;
        $customizer->add_setting($setting, [
            'default' => pm_canary_default_template($key),
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        $customizer->add_control($setting, [
            'label' => 'Modello · ' . $model['label'],
            'description' => 'Usa {original} per il testo di base e {canary} per il marcatore. Lascia vuoto per mantenere il testo di base.',
            'section' => $section,
            'type' => 'text',
        ]);

        $settings = [];
        $choices = [];
        foreach ($model['areas'] as $area) {
            $area_setting = "pm_canary_model_area_{$key}_{$area}";
            $settings[$area] = $area_setting;
            $choices[$area] = $area_labels[$area];
            $customizer->add_setting($area_setting, [
                'default' => pm_canary_default_model_area($area),
                'sanitize_callback' => 'pm_customize_checkbox',
            ]);
        }

        $customizer->add_control(new class($customizer, $setting . '_areas', [
            'label' => 'Aree di applicazione',
            'section' => $section,
            'settings' => $settings,
            'choices' => $choices,
            'active_callback' => $is_custom_mode,
        ]) extends WP_Customize_Control {
            protected function render_content() {
                ?>
                <fieldset>
                    <legend class="customize-control-title"><?php echo esc_html($this->label); ?></legend>
                    <?php foreach ($this->choices as $area => $label) : ?>
                        <div class="customize-control-checkbox">
                            <label>
                                <input type="checkbox" <?php $this->link($area); ?> <?php checked($this->value($area)); ?>>
                                <?php echo esc_html($label); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
                <?php
            }
        });
    }
});

add_action('customize_save', static function () {
    if (get_theme_mod('pm_canary_model_area_defaults', null) !== null) {
        return;
    }

    // Snapshot the shared areas before the first publish can change them.
    $defaults = [];
    foreach (array_keys(pm_canary_areas()) as $area) {
        $defaults[$area] = pm_canary_default_model_area($area);
    }
    set_theme_mod('pm_canary_model_area_defaults', $defaults);
});