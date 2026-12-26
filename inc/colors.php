<?php
defined('ABSPATH') || exit;

// Theme Settings > Colors. Each row keeps its own variable (color1, color2, ...), so reordering is safe.
function risyn_colors(): array
{
    $colors = [];
    foreach ((array) risyn_option('theme_colors') as $row) {
        $key = $row['variable'] ?? '';
        $value = sanitize_hex_color($row['color'] ?? '');
        if ($value && preg_match('/^color\d{1,3}$/', $key)) {
            $colors[$key] = ['label' => $row['name'] ?: $key, 'value' => $value];
        }
    }
    return $colors;
}

function risyn_color_choices(): array
{
    return array_map(fn($color) => $color['label'], risyn_colors()) ?: ['default' => __('Default', 'risyndigital')];
}

// Readable text on a color: dark on light, white on dark.
function risyn_contrast(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = preg_replace('/./', '$0$0', $hex);
    }
    [$r, $g, $b] = array_map(function ($part) {
        $c = hexdec($part) / 255;
        return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }, str_split($hex, 2));

    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.4 ? '#1E1E1E' : '#FFFFFF';
}

// Variables, button colors and row backgrounds.
function risyn_color_css(): string
{
    $variables = $rules = '';
    foreach (risyn_colors() as $key => $color) {
        $variables .= sprintf('--risyn-%1$s:%2$s;--risyn-%1$s-text:%3$s;', $key, $color['value'], risyn_contrast($color['value']));
        $rules .= sprintf(
            '.row .risyn-btn.%1$s{--button-color:var(--risyn-%1$s);--button-text:var(--risyn-%1$s-text)}'
            . '.row.has-bg-%1$s{background:var(--risyn-%1$s);color:var(--risyn-%1$s-text)}',
            $key
        );
    }
    return $variables ? ":root{{$variables}}$rules" : '';
}

foreach (['field_rd_buttons_color', 'field_risyn_404_button_color'] as $risyn_key) {
    add_filter("acf/load_field/key=$risyn_key", function (array $field) {
        $field['choices'] = risyn_color_choices();
        $field['default_value'] = array_key_first($field['choices']);
        return $field;
    });
}

add_filter('acf/load_field/key=field_rd_row_background', function (array $field) {
    $field['choices'] = ['none' => __('None', 'risyndigital')] + array_map(fn($color) => $color['label'], risyn_colors());
    return $field;
});

// New and duplicated rows get the next free number. Numbers are never reused.
add_action('acf/save_post', function ($post_id) {
    if ($post_id !== 'options') {
        return;
    }
    $last = (int) get_option('risyn_color_last');
    $used = [];
    for ($i = 0, $count = (int) get_option('options_theme_colors'); $i < $count; $i++) {
        $option = "options_theme_colors_{$i}_variable";
        $key = (string) get_option($option);
        if (!preg_match('/^color\d{1,3}$/', $key) || isset($used[$key])) {
            $key = 'color' . ++$last;
            update_option($option, $key, false);
        }
        $used[$key] = true;
        $last = max($last, (int) substr($key, 5));
    }
    update_option('risyn_color_last', $last, false);
}, 20);
