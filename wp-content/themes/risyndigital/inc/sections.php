<?php
defined('ABSPATH') || exit;

// Contract: every ACF options page (made in the ACF plugin or in code) is listed under "Sections".
// Order: Header, Sidebar, Footer, then A-Z. Theme Settings stays under "Risyn Digital".
add_filter('acf/get_options_page', function ($page, $slug) {
    // Pages that already sit under another menu (for instance of a plugin) stay there.
    if ($page && $slug !== 'risyn-settings' && in_array($page['parent_slug'] ?? '', ['', 'none', 'risyn-sections'], true)) {
        $page['parent_slug'] = 'risyn-sections';
        $page['redirect'] = false;
        $page['position'] = null;
    }
    return $page;
}, 10, 2);

// The menu only exists when there is at least one page. ACF adds its pages at priority 99.
add_action('admin_menu', function () {
    if (!function_exists('acf_get_options_pages')) {
        return;
    }
    $pages = array_filter(acf_get_options_pages() ?: [], fn($page) => ($page['parent_slug'] ?? '') === 'risyn-sections');
    if ($pages) {
        $capability = in_array(true, array_map(fn($page) => current_user_can($page['capability']), $pages), true) ? 'read' : 'do_not_allow';
        add_menu_page(__('Sections', 'risyndigital'), __('Sections', 'risyndigital'), $capability, 'risyn-sections', '', 'dashicons-layout', 59);
    }
}, 98);

add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['risyn-sections'])) {
        return;
    }
    remove_submenu_page('risyn-sections', 'risyn-sections');
    $rank = function (string $title): int {
        foreach (['header', 'sidebar', 'footer'] as $i => $name) {
            if (stripos($title, $name) !== false) {
                return $i;
            }
        }
        return 3;
    };
    usort($submenu['risyn-sections'], fn($a, $b) => [$rank($a[0]), strtolower($a[0])] <=> [$rank($b[0]), strtolower($b[0])]);
}, 100);
