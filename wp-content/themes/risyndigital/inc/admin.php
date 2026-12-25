<?php
defined('ABSPATH') || exit;

const RISYN_CLIENT_ROLE = 'risyn_site_admin';

// Clients get the "Site Administrator" role. Administrators are never restricted.
function risyn_is_client(): bool
{
    return in_array(RISYN_CLIENT_ROLE, wp_get_current_user()->roles, true) && !current_user_can('manage_options');
}

add_action('init', function () {
    // Extend per site, e.g. for a shop: add_filter('risyn_client_caps', ...)
    $caps = apply_filters('risyn_client_caps', [
        'read', 'upload_files', 'edit_theme_options', 'manage_categories',
        'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages', 'read_private_pages',
        'publish_pages', 'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages',
        'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts', 'read_private_posts',
        'publish_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts',
    ]);
    $hash = md5(implode(',', $caps));
    if (get_role(RISYN_CLIENT_ROLE) && get_option('risyn_role_hash') === $hash) {
        return;
    }
    remove_role(RISYN_CLIENT_ROLE);
    add_role(RISYN_CLIENT_ROLE, 'Site Administrator', array_fill_keys($caps, true));
    update_option('risyn_role_hash', $hash);
});

// Client menu: everything not listed here is hidden.
add_action('admin_menu', function () {
    if (!risyn_is_client()) {
        return;
    }
    $allowed = ['index.php', 'upload.php', 'edit.php?post_type=page', 'nav-menus.php', 'themes.php', 'risyn-sections', 'ninja-forms', 'profile.php'];
    if (!apply_filters('risyn_hide_posts', true)) {
        $allowed[] = 'edit.php';
    }
    foreach (get_post_types(['_builtin' => false, 'show_ui' => true, 'show_in_menu' => true]) as $type) {
        if (!str_starts_with($type, 'acf-')) {
            $allowed[] = "edit.php?post_type=$type";
        }
    }
    $allowed = apply_filters('risyn_client_menu', $allowed);

    global $menu;
    foreach ($menu as $item) {
        if (!str_starts_with($item[2], 'separator') && !in_array($item[2], $allowed, true)) {
            remove_menu_page($item[2]);
        }
    }

    // Under "Risyn Digital" a client only gets Theme Settings.
    global $submenu;
    foreach ($submenu['themes.php'] ?? [] as $item) {
        if ($item[2] !== 'risyn-settings') {
            remove_submenu_page('themes.php', $item[2]);
        }
    }
}, PHP_INT_MAX);

// Hidden screens are also blocked when opened by URL.
add_action('admin_init', function () {
    global $pagenow;
    $blocked = ['themes.php', 'customize.php', 'site-editor.php', 'widgets.php', 'font-library.php', 'tools.php', 'edit-comments.php'];
    $settings = $pagenow === 'themes.php' && ($_GET['page'] ?? '') === 'risyn-settings';
    if (in_array($pagenow, $blocked, true) && !$settings && risyn_is_client()) {
        wp_safe_redirect(admin_url());
        exit;
    }
});

// Unused screens are hidden for everyone, administrators included.
add_action('admin_menu', function () {
    global $submenu;
    foreach ($submenu['themes.php'] ?? [] as $i => $item) {
        foreach (['site-editor.php', 'customize.php', 'font-library.php'] as $screen) {
            if (str_starts_with($item[2], $screen)) {
                unset($submenu['themes.php'][$i]);
            }
        }
    }
    // WordPress AI connectors are not part of this workflow.
    remove_submenu_page('options-general.php', 'options-connectors.php');
    if (apply_filters('risyn_hide_posts', true)) {
        remove_menu_page('edit.php');
        remove_submenu_page('options-general.php', 'options-writing.php');
    }
    if (apply_filters('risyn_disable_comments', true)) {
        remove_menu_page('edit-comments.php');
        remove_submenu_page('options-general.php', 'options-discussion.php');
    }
}, 1000);

add_action('admin_bar_menu', function ($bar) {
    $nodes = ['wp-logo', 'command-palette', 'search', 'customize', 'site-editor'];
    if (apply_filters('risyn_hide_posts', true)) {
        $nodes[] = 'new-post';
    }
    if (apply_filters('risyn_disable_comments', true)) {
        $nodes[] = 'comments';
    }
    if (risyn_is_client()) {
        array_push($nodes, 'themes', 'widgets', 'new-user');
    }
    array_map([$bar, 'remove_node'], $nodes);
}, PHP_INT_MAX);

// Empty dashboard for everyone: no core or plugin widgets. Notices stay.
add_action('wp_dashboard_setup', function () {
    global $wp_meta_boxes;
    $wp_meta_boxes['dashboard'] = [];
    remove_action('welcome_panel', 'wp_welcome_panel');
}, PHP_INT_MAX);
add_action('admin_head-index.php', fn() => print '<style>#dashboard-widgets-wrap{display:none}</style>');

// No help tabs, and no screen options on the dashboard.
add_action('admin_head', fn() => get_current_screen()?->remove_help_tabs(), PHP_INT_MAX);
add_filter('screen_options_show_screen', fn($show, $screen) => $screen->id === 'dashboard' ? false : $show, 10, 2);

// Ninja Forms: clients may read submissions, not edit forms.
foreach (['ninja_forms_admin_parent_menu_capabilities', 'ninja_forms_admin_submissions_capabilities'] as $risyn_filter) {
    add_filter($risyn_filter, fn($capability) => risyn_is_client() ? 'edit_pages' : $capability);
}
add_filter('ninja_forms_api_allow_get_submissions', fn($allowed) => $allowed || risyn_is_client());

// Administrators: "Appearance" becomes "Risyn Digital" (with Plugins inside), and Menus gets its own item.
add_action('admin_menu', function () {
    global $menu;
    foreach ($menu as $i => $item) {
        if (($item[2] ?? '') === 'themes.php') {
            $menu[$i][0] = 'Risyn Digital';
            $menu[$i][6] = get_theme_file_uri('assets/img/menu-icon.png');
        }
    }
    remove_menu_page('plugins.php');
    add_submenu_page('themes.php', __('Plugins'), __('Plugins'), 'activate_plugins', 'plugins.php');
    remove_submenu_page('themes.php', 'nav-menus.php');
    add_menu_page(__('Menus'), __('Menus'), 'edit_theme_options', 'nav-menus.php', '', 'dashicons-menu', 60);
}, 999);

add_filter('parent_file', function ($parent) {
    global $pagenow;
    return $pagenow === 'nav-menus.php' ? 'nav-menus.php' : $parent;
});

add_filter('admin_footer_text', fn() => 'Developed by Risyn Digital');

add_action('admin_head', function () {
    echo '<style>#adminmenu #menu-appearance .wp-menu-image img{width:16px;height:16px;padding-top:9px;opacity:.85}</style>';
});
