<?php
defined('ABSPATH') || exit;

// Starter colors in Theme Settings > Colors. Added once; edit or remove them there.
add_action('init', function () {
    if (get_option('risyn_default_colors')) {
        return;
    }
    $count = (int) get_option('options_theme_colors');
    $used = [];
    for ($i = 0; $i < $count; $i++) {
        $used[] = get_option("options_theme_colors_{$i}_variable");
    }
    $colors = [
        'color1' => ['Orange', '#E38F1C'], 'color2' => ['Blue', '#4357AD'], 'color3' => ['Accent', '#F9A23B'],
        'color4' => ['Background', '#1E1E1E'], 'color5' => ['White', '#FFFFFF'],
    ];
    foreach (array_diff_key($colors, array_flip($used)) as $variable => [$name, $color]) {
        foreach (['name' => [$name, 'name'], 'color' => [$color, 'value'], 'variable' => [$variable, 'variable']] as $field => [$value, $key]) {
            update_option("options_theme_colors_{$count}_$field", $value);
            update_option("_options_theme_colors_{$count}_$field", "field_risyn_color_$key");
        }
        $count++;
    }
    update_option('options_theme_colors', $count);
    update_option('_options_theme_colors', 'field_risyn_theme_colors');
    update_option('risyn_color_last', max(5, (int) get_option('risyn_color_last')));
    update_option('risyn_default_colors', 1);
}, 19);
