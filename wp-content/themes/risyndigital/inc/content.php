<?php
defined('ABSPATH') || exit;

// Contract: everything in <main> is a row. Own rows print their section; all other content gets this shell.
function risyn_wp_row(string $name, string $html, string $group = 'text'): string
{
    risyn_use('post');
    return sprintf(
        '<section class="%s"><div class="row-container"><div class="blocks-container">'
        . '<div class="blocks-group %s-group"><div class="block %s">'
        . "\n\n%s\n\n"
        . '</div></div></div></div></section>',
        esc_attr("row wp $name"),
        esc_attr($group),
        esc_attr($name),
        $html
    );
}

// Marks blocks that sit directly in the post content.
add_filter('render_block_data', function (array $block, array $source, $parent) {
    if (!$parent && doing_filter('the_content') && is_singular() && !str_starts_with((string) $block['blockName'], 'risyn/')) {
        $block['risynWrap'] = true;
    }
    return $block;
}, 10, 3);

add_filter('render_block', function (string $html, array $block) {
    if (empty($block['risynWrap']) || trim($html) === '') {
        return $html;
    }
    $name = sanitize_html_class(basename((string) $block['blockName'])) ?: 'classic';
    $groups = ['image' => 'image', 'gallery' => 'image', 'buttons' => 'button', 'embed' => 'video', 'video' => 'video'];
    return risyn_wp_row($name, $html, $groups[$name] ?? 'text');
}, 20, 2);
