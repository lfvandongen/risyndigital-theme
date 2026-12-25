<?php
defined('ABSPATH') || exit;

// Plugins the theme needs. A child can add its own with the 'risyn_required_plugins' filter.
// 'folder' is the plugin directory; 'wporg' false means it cannot be installed from wordpress.org.
function risyn_required_plugins(): array
{
    return apply_filters('risyn_required_plugins', [
        ['name' => 'Advanced Custom Fields PRO', 'folder' => 'advanced-custom-fields-pro', 'wporg' => false],
        ['name' => 'Ninja Forms', 'folder' => 'ninja-forms', 'wporg' => true],
        ['name' => 'Post SMTP', 'folder' => 'post-smtp', 'wporg' => true],
        ['name' => 'LiteSpeed Cache', 'folder' => 'litespeed-cache', 'wporg' => true],
    ]);
}

add_action('admin_notices', function () {
    if (!current_user_can('activate_plugins')) {
        return;
    }
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $rows = [];

    foreach (risyn_required_plugins() as $plugin) {
        $files = array_filter(array_keys(get_plugins()), fn($file) => str_starts_with($file, $plugin['folder'] . '/'));
        $file = reset($files);
        if ($file && is_plugin_active($file)) {
            continue;
        }
        $link = '';
        if ($file) {
            $url = wp_nonce_url(admin_url('plugins.php?action=activate&plugin=' . rawurlencode($file)), "activate-plugin_$file");
            $link = [$url, __('Activate', 'risyndigital')];
        } elseif ($plugin['wporg'] && current_user_can('install_plugins')) {
            $url = wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=' . $plugin['folder']), 'install-plugin_' . $plugin['folder']);
            $link = [$url, __('Install', 'risyndigital')];
        }
        $action = $link ? sprintf('<a href="%s">%s</a>', esc_url($link[0]), esc_html($link[1])) : '';
        if (!$file && !$plugin['wporg']) {
            $action = esc_html__('download it from your account, then upload it under Plugins > Add New', 'risyndigital');
        }
        $rows[] = '<li><strong>' . esc_html($plugin['name']) . '</strong>' . ($action ? " — $action" : '') . '</li>';
    }

    if ($rows) {
        echo '<div class="notice notice-error"><p>' . esc_html__('This theme needs these plugins to be installed and active:', 'risyndigital')
            . '</p><ul style="list-style:disc;padding-left:1.5em">' . implode('', $rows) . '</ul></div>';
    }
});
