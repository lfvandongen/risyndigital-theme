<?php
defined('ABSPATH') || exit;

function risyn_has_mobile_menu(): bool
{
    return has_nav_menu('primary') && apply_filters('risyn_mobile_menu', true);
}

// Contract: the button that opens the mobile menu, for use in the Header.
function risyn_menu_button(): string
{
    if (!risyn_has_mobile_menu()) {
        return '';
    }
    return sprintf(
        '<button type="button" class="risyn-menu-toggle" aria-controls="menu-drawer" aria-expanded="false" aria-label="%s"><span aria-hidden="true"></span></button>',
        esc_attr__('Open menu', 'risyndigital')
    );
}

add_action('wp_enqueue_scripts', function () {
    if (!risyn_has_mobile_menu()) {
        return;
    }
    risyn_register_asset('risyn-menu', 'assets/css/responsive-menu.css', ['risyn-base']);
    wp_enqueue_style('risyn-menu');
    // Children made before 2.16.2 bring their own menu script.
    if (!is_file(get_stylesheet_directory() . '/scripts/menu.js')) {
        risyn_register_asset('risyn-menu', 'assets/js/menu.js');
        wp_enqueue_script('risyn-menu');
    }
}, 11);
