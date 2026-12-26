<?php
defined('ABSPATH') || exit;

function risyn_option(string $name)
{
    return function_exists('get_field') ? get_field($name, 'option') : null;
}

function risyn_sidebar_items(): array
{
    $items = risyn_option('sidebar_items');
    return is_array($items) ? $items : [];
}

// Code from Theme Settings > Scripts, printed unchanged. Only administrators can edit it.
foreach (['wp_head' => 'header_code', 'wp_body_open' => 'body_code', 'wp_footer' => 'footer_code'] as $risyn_hook => $risyn_name) {
    add_action($risyn_hook, function () use ($risyn_name) {
        echo get_option("options_$risyn_name", '');
    }, 99);
}

add_action('acf/init', function () {
    if (!function_exists('acf_add_options_sub_page')) {
        return;
    }
    acf_add_options_sub_page([
        'page_title' => __('Theme Settings', 'risyndigital'),
        'menu_title' => __('Theme Settings', 'risyndigital'),
        'menu_slug' => 'risyn-settings',
        'parent_slug' => 'themes.php',
        'capability' => 'edit_theme_options',
    ]);

    $field = fn(string $name, string $label, string $type, array $extra = []) =>
        ['key' => "field_risyn_$name", 'name' => $name, 'label' => $label, 'type' => $type] + $extra;

    $fields = [
        $field('tab_404', __('404 Page', 'risyndigital'), 'tab'),
        $field('404_title', __('Title', 'risyndigital'), 'text'),
        $field('404_text', __('Text', 'risyndigital'), 'wysiwyg'),
        $field('404_buttons', __('Buttons', 'risyndigital'), 'repeater', [
            'layout' => 'table',
            'button_label' => __('Add Button', 'risyndigital'),
            'sub_fields' => [['key' => 'field_risyn_404_button_link', 'name' => 'link', 'label' => __('Button', 'risyndigital'), 'type' => 'link'],
                ['key' => 'field_risyn_404_button_color', 'name' => 'color', 'label' => __('Color', 'risyndigital'), 'type' => 'select', 'choices' => []]],
        ]),
    ];
    // Always registered, so visitors get the values too. Only administrators see or save them.
    $code = ['rows' => 8, 'new_lines' => ''];
    array_unshift(
        $fields,
        $field('tab_colors', __('Colors', 'risyndigital'), 'tab'),
        $field('theme_colors', __('Colors', 'risyndigital'), 'repeater', [
            'name' => 'theme_colors',
            'layout' => 'table',
            'max' => 999,
            'button_label' => __('Add Color', 'risyndigital'),
            'sub_fields' => [
                ['key' => 'field_risyn_color_name', 'name' => 'name', 'label' => __('Name', 'risyndigital'), 'type' => 'text', 'required' => 1],
                ['key' => 'field_risyn_color_value', 'name' => 'color', 'label' => __('Color', 'risyndigital'), 'type' => 'color_picker', 'required' => 1],
                ['key' => 'field_risyn_color_variable', 'name' => 'variable', 'label' => __('Variable', 'risyndigital'), 'type' => 'text', 'readonly' => 1, 'placeholder' => __('Set on save', 'risyndigital')],
            ],
        ])
    );
    array_push(
        $fields,
        $field('tab_scripts', __('Scripts', 'risyndigital'), 'tab'),
        $field('header_code', __('Header Code', 'risyndigital'), 'textarea', $code),
        $field('body_code', __('Body Code', 'risyndigital'), 'textarea', $code),
        $field('footer_code', __('Footer Code', 'risyndigital'), 'textarea', $code)
    );

    acf_add_local_field_group([
        'key' => 'group_risyn_settings',
        'title' => __('Theme Settings', 'risyndigital'),
        'fields' => $fields,
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'risyn-settings']]],
    ]);
});

const RISYN_ADMIN_FIELDS = ['tab_colors', 'theme_colors', 'tab_scripts', 'header_code', 'body_code', 'footer_code'];

foreach (RISYN_ADMIN_FIELDS as $risyn_name) {
    add_filter("acf/prepare_field/key=field_risyn_$risyn_name", fn($field) => current_user_can('manage_options') ? $field : false);
}

add_filter('acf/pre_update_value', function ($check, $value, $post_id, $field) {
    $locked = in_array(str_replace('field_risyn_', '', $field['key'] ?? ''), RISYN_ADMIN_FIELDS, true);
    return $locked && !current_user_can('manage_options') ? false : $check;
}, 10, 4);
