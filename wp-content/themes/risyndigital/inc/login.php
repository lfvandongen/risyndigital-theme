<?php
defined('ABSPATH') || exit;

// Login screen. A child changes the look with its own assets/css/login.css or assets/img/logo-dark.webp.
add_action('login_enqueue_scripts', function () {
    risyn_register_asset('risyn-login', 'assets/css/login.css');
    wp_enqueue_style('risyn-login');
    wp_add_inline_style('risyn-login', sprintf('.login h1 a{background-image:url("%s")}', esc_url(get_theme_file_uri('assets/img/logo-dark.webp'))));
});

add_filter('login_headerurl', fn() => 'https://www.risyndigital.com');
add_filter('login_headertext', fn() => 'Risyn Digital');

add_action('login_footer', function () {
    echo '<p class="risyn-contact">If you have any questions or problems, please contact us at <a href="mailto:info@risyndigital.com">info@risyndigital.com</a></p>';
});
