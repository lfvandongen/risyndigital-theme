<?php
defined('ABSPATH') || exit;

const RISYN_LOGIN_ATTEMPTS = 5;

// XML-RPC off.
if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
    status_header(403);
    exit;
}
add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'rsd_link');
add_filter('wp_headers', function (array $headers) {
    unset($headers['X-Pingback']);
    return $headers;
});

// Usernames are not listed anywhere for visitors.
add_filter('rest_endpoints', function (array $endpoints) {
    if (!is_user_logged_in()) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('oembed_response_data', function (array $data) {
    unset($data['author_name'], $data['author_url']);
    return $data;
});
add_action('template_redirect', function () {
    global $wp_query;
    if (is_author() || isset($_GET['author'])) {
        $wp_query->set_404();
        $wp_query->posts = [];
        $wp_query->post_count = 0;
        status_header(404);
        remove_action('template_redirect', 'redirect_canonical');
    }
}, 1);

// Login limit per IP address: 5 failures lock it for 15 minutes.
function risyn_login_key(): string
{
    return 'risyn_login_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
}

add_filter('authenticate', function ($user, $username) {
    if ($username && (int) get_transient(risyn_login_key()) >= RISYN_LOGIN_ATTEMPTS) {
        return new WP_Error('risyn_locked', __('Too many attempts. Try again in 15 minutes.', 'risyndigital'));
    }
    // Never reveal whether a username exists.
    if (is_wp_error($user) && array_intersect($user->get_error_codes(), ['invalid_username', 'invalid_email', 'incorrect_password'])) {
        return new WP_Error('risyn_login', __('Incorrect username or password.', 'risyndigital'));
    }
    return $user;
}, 100, 2);

add_action('wp_login_failed', function () {
    $count = (int) get_transient(risyn_login_key());
    if ($count < RISYN_LOGIN_ATTEMPTS) {
        set_transient(risyn_login_key(), $count + 1, 15 * MINUTE_IN_SECONDS);
    }
});

add_action('wp_login', fn() => delete_transient(risyn_login_key()));
