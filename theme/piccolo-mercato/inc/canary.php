<?php
function pm_canary_default_template(string $kind): string {
    return $kind === 'aria' ? '{canary}' : '{original} {canary}';
}

function pm_canary_models(): array {
    $text_areas = ['navigation', 'headings', 'cards', 'reviews', 'chat', 'checkout'];
    return [
        'text' => ['label' => 'Testi visibili', 'areas' => $text_areas],
        'aria' => ['label' => 'Etichette, descrizioni e dettagli', 'areas' => array_keys(pm_canary_areas())],
        'search' => ['label' => 'Segnaposto della ricerca', 'areas' => ['search']],
        'chat' => ['label' => 'Segnaposto della chat', 'areas' => ['chat']],
        'review' => ['label' => 'Segnaposto delle recensioni', 'areas' => ['reviews']],
        'checkout' => ['label' => 'Segnaposto dell’acquisto', 'areas' => ['checkout']],
    ];
}

function pm_canary_default_model_area(string $area): bool {
    $mods = get_theme_mods();
    return (bool) ($mods['pm_canary_model_area_defaults'][$area] ?? $mods['pm_canary_area_' . $area] ?? true);
}

function pm_canary_active(string $area, string $channel, string $model): bool {
    $mode = get_theme_mod('pm_canary_mode', 'off');
    if ($mode === 'custom') {
        return get_theme_mod('pm_canary_channel_' . $channel, false)
            && in_array($area, pm_canary_models()[$model]['areas'] ?? [], true)
            && get_theme_mod("pm_canary_model_area_{$model}_{$area}", pm_canary_default_model_area($area));
    }

    return ($mode === 'all' || $mode === $channel) && get_theme_mod('pm_canary_area_' . $area, true);
}

function pm_canary_value(string $area, string $scope, string $channel, string $original, string $kind, ?string $override = null): string {
    if (!pm_canary_active($area, $channel, $kind)) {
        return $original;
    }

    $template = $override ?? (string) get_theme_mod('pm_canary_template_' . $kind, pm_canary_default_template($kind));
    if ($template === '') {
        return $original;
    }

    $marker = get_theme_mod('pm_canary_prefix', 'SPAX') . '-' . sanitize_title($scope) . '-' . $channel;
    $value = strtr($template, ['{original}' => $original, '{canary}' => $marker]);
    if (!str_contains($template, '{canary}')) {
        $value .= ' ' . $marker;
    }
    if ($original !== '' && !str_contains($template, '{original}') && in_array($channel, ['text', 'label', 'labelledby', 'errormessage'], true)) {
        $value = $original . ' ' . $value;
    }

    return trim($value);
}

function pm_canary_text(string $area, string $scope, string $value): string {
    return pm_canary_value($area, $scope, 'text', $value, 'text');
}

function pm_canary_markup(string $area, string $scope, string $name, string $label_id = '', ?string $override = null): array {
    $attributes = $label_id === '' ? [] : ['aria-labelledby' => $label_id];
    $references = '';

    $label = pm_canary_value($area, $scope, 'label', '', 'aria', $override);
    foreach (['labelledby' => 'aria-labelledby', 'details' => 'aria-details', 'detailsby' => 'aria-details'] as $channel => $attribute) {
        $value = pm_canary_value($area, $scope, $channel, '', 'aria', $override);
        if ($value === '') {
            continue;
        }

        $id = wp_unique_id('pm-reference-');
        $existing = $attributes[$attribute] ?? '';
        if ($channel === 'labelledby' && $existing === '') {
            $value = trim($name . ' ' . $value);
        }
        if ($channel === 'labelledby' && $label !== '') {
            $value .= ' ' . $label;
        }
        $attributes[$attribute] = trim($existing . ' ' . $id);
        $references .= '<span class="sr-only" id="' . esc_attr($id) . '">' . esc_html($value) . '</span>';
    }

    if ($label !== '' && ($attributes['aria-labelledby'] ?? '') === $label_id) {
        unset($attributes['aria-labelledby']);
        $attributes['aria-label'] = trim($name . ' ' . $label);
    }

    $description = pm_canary_value($area, $scope, 'description', '', 'aria', $override);
    if ($description !== '') {
        $attributes['aria-description'] = $description;
    }

    return [$attributes, $references];
}

function pm_print_attributes(array $attributes): void {
    foreach ($attributes as $attribute => $value) {
        printf(' %s="%s"', esc_attr($attribute), esc_attr($value));
    }
}