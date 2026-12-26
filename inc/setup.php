<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('risyndigital', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'script', 'style']);
    remove_theme_support('core-block-patterns');
    register_nav_menus([
        'primary' => __('Main Menu', 'risyndigital'),
    ]);
});

remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');

// No calls to outside services: no emoji CDN, no Gravatar.
add_filter('emoji_svg_url', '__return_false');
add_filter('pre_option_show_avatars', '__return_zero');

// Code is edited in files, never in wp-admin.
if (!defined('DISALLOW_FILE_EDIT')) {
    define('DISALLOW_FILE_EDIT', true);
}

add_filter('should_load_separate_core_block_assets', '__return_true');

// Comments are off. Re-enable per site: add_filter('risyn_disable_comments', '__return_false');
add_action('init', function () {
    if (!apply_filters('risyn_disable_comments', true)) {
        return;
    }
    foreach (get_post_types() as $type) {
        remove_post_type_support($type, 'comments');
        remove_post_type_support($type, 'trackbacks');
    }
    add_filter('comments_open', '__return_false', 20);
    add_filter('pings_open', '__return_false', 20);
}, 100);

// Menu links to other websites open in a new tab.
add_filter('nav_menu_link_attributes', function (array $attributes) {
    $host = wp_parse_url($attributes['href'] ?? '', PHP_URL_HOST);
    if ($host && $host !== wp_parse_url(home_url(), PHP_URL_HOST)) {
        $attributes['target'] = '_blank';
        $attributes['rel'] = 'noopener';
    }
    return $attributes;
});
