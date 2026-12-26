<?php
defined('ABSPATH') || exit;

const RISYN_LOGIN_ATTEMPTS = 5;      // Per IP address and username.
const RISYN_LOGIN_IP_ATTEMPTS = 20;  // Per IP address, all usernames together.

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

// Login limit: 5 failures lock a username, 20 lock the IP address, for 15 minutes. Behind a proxy many
// visitors share one IP address, so one person's typos must not lock out the others.
function risyn_login_key(string $username = ''): string
{
    return 'risyn_login_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . strtolower(trim($username)));
}

function risyn_login_locked(string $username): bool
{
    return (int) get_transient(risyn_login_key()) >= RISYN_LOGIN_IP_ATTEMPTS
        || (int) get_transient(risyn_login_key($username)) >= RISYN_LOGIN_ATTEMPTS;
}

add_filter('authenticate', function ($user, $username) {
    if ($username && risyn_login_locked($username)) {
        return new WP_Error('risyn_locked', __('Too many attempts. Try again in 15 minutes.', 'risyndigital'));
    }
    // Never reveal whether a username exists.
    if (is_wp_error($user) && array_intersect($user->get_error_codes(), ['invalid_username', 'invalid_email', 'incorrect_password'])) {
        return new WP_Error('risyn_login', __('Incorrect username or password.', 'risyndigital'));
    }
    return $user;
}, 100, 2);

add_action('wp_login_failed', function (string $username) {
    if (risyn_login_locked($username)) {
        return;
    }
    foreach ([risyn_login_key(), risyn_login_key($username)] as $key) {
        set_transient($key, (int) get_transient($key) + 1, 15 * MINUTE_IN_SECONDS);
    }
});

add_action('wp_login', function (string $login, WP_User $user) {
    delete_transient(risyn_login_key($login));
    delete_transient(risyn_login_key($user->user_email));
}, 10, 2);

// "Lost your password?" answers the same for unknown accounts.
add_filter('lostpassword_errors', function (WP_Error $errors, $user) {
    if (!$user && ($GLOBALS['pagenow'] ?? '') === 'wp-login.php' && !array_diff($errors->get_error_codes(), ['invalid_email'])) {
        wp_safe_redirect(!empty($_REQUEST['redirect_to']) ? wp_unslash($_REQUEST['redirect_to']) : 'wp-login.php?checkemail=confirm');
        exit;
    }
    return $errors;
}, 100, 2);
