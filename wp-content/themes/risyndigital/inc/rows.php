<?php
defined('ABSPATH') || exit;

// Parent field groups (Buttons, Row Settings). A child file with the same group key wins.
add_filter('acf/settings/load_json', fn(array $paths) => array_merge([get_template_directory() . '/acf-json'], $paths));

// Contract: every rows/<slug>/ with a block.json is a full width row named risyn/<slug>.
// block.json + <slug>.php + optional style.css and script.js, loaded only on pages that use the row.
add_action('init', function () {
    foreach (risyn_files('rows/*/block.json') as $path => $file) {
        $dir = dirname($path);
        $handle = 'risyn-row-' . basename($dir);
        risyn_register_asset($handle, "$dir/style.css");
        risyn_register_asset($handle, "$dir/script.js");
        $args = [];
        if (wp_style_is($handle, 'registered')) {
            $args['style_handles'] = [$handle];
        }
        if (wp_script_is($handle, 'registered')) {
            $args['view_script_handles'] = [$handle];
        }
        register_block_type($file, $args);
    }
});

// Contract: renderCallback of every row. The row file prints the whole <section> and gets
// $row_name, $row_class, $row_id, $title_tag (h1/h2), $block, $is_preview and $post_id.
function risyn_render_row(array $block, string $content = '', bool $is_preview = false, $post_id = 0): void
{
    $row_name = basename($block['name']);
    $template = get_theme_file_path("rows/$row_name/$row_name.php");
    if (!is_file($template)) {
        return;
    }
    $row_class = implode(' ', array_filter(apply_filters('risyn_row_classes', [
        'row',
        'risyn',
        $row_name,
        'has-bg-' . (get_field('risyn_background') ?: 'none'),
        'has-space-' . (get_field('risyn_spacing') ?: 'normal'),
        'is-align-' . (get_field('risyn_align') ?: 'left'),
        $block['className'] ?? '',
    ], $block)));
    $row_id = $block['anchor'] ?? '';
    $title_tag = get_field('risyn_heading') === 'h1' ? 'h1' : 'h2';
    require $template;
}

// Core blocks for blog posts. Pages only take rows; allow core blocks there with 'risyn_page_core_blocks'.
function risyn_core_blocks(): array
{
    return apply_filters('risyn_core_blocks', [
        'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/image', 'core/gallery',
        'core/buttons', 'core/button', 'core/quote', 'core/table', 'core/separator', 'core/embed', 'core/shortcode',
    ]);
}

// Restricts pages and posts only. Content that already uses other blocks (e.g. from a plugin) stays unrestricted.
add_filter('allowed_block_types_all', function ($allowed, $context) {
    $post = $context->post ?? null;
    if (!$post || !in_array($post->post_type, ['page', 'post'], true)) {
        return $allowed;
    }
    $own = [];
    foreach (risyn_files('rows/*/block.json') as $path => $file) {
        $own[] = 'risyn/' . basename(dirname($path));
    }
    $list = array_merge($own, $post->post_type === 'page' ? apply_filters('risyn_page_core_blocks', []) : risyn_core_blocks());

    preg_match_all('/<!-- wp:([a-z0-9\/-]+)/', $post->post_content, $found);
    foreach ($found[1] as $name) {
        if (!in_array(str_contains($name, '/') ? $name : "core/$name", $list, true)) {
            return $allowed;
        }
    }
    return $list;
}, 10, 2);

add_filter('block_editor_settings_all', function (array $settings) {
    if (!current_user_can('manage_options')) {
        $settings['canLockBlocks'] = false;
        $settings['codeEditingEnabled'] = false;
    }
    $settings['enableOpenverseMediaCategory'] = false;
    return $settings;
});

add_filter('should_load_remote_block_patterns', '__return_false');
remove_action('enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets');

// Any ACF select named "risyn_form" lists the Ninja Forms of the site.
add_filter('acf/load_field/name=risyn_form', function (array $field) {
    $field['choices'] = [];
    if (function_exists('Ninja_Forms')) {
        foreach (Ninja_Forms()->form()->get_forms() as $form) {
            $field['choices'][$form->get_id()] = $form->get_setting('title');
        }
    }
    return $field;
});
