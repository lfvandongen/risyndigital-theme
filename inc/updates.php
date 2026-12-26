<?php
defined('ABSPATH') || exit;

/*
 * Parent updates from GitHub. Fill in "owner/repo"; empty means off.
 * The repo root is this theme folder. Raise Version in style.css to release.
 * Private repo: define('RISYN_GITHUB_TOKEN', '...') in wp-config.php.
 */
const RISYN_GITHUB_REPO = 'lfvandongen/risyndigital-theme';
const RISYN_GITHUB_BRANCH = 'main';

if (RISYN_GITHUB_REPO === '') {
    return;
}

function risyn_github_api(string $path): string
{
    return 'https://api.github.com/repos/' . RISYN_GITHUB_REPO . "/$path";
}

add_filter('http_request_args', function (array $args, string $url) {
    if (str_starts_with($url, risyn_github_api(''))) {
        if (defined('RISYN_GITHUB_TOKEN')) {
            $args['headers']['Authorization'] = 'Bearer ' . RISYN_GITHUB_TOKEN;
        }
        if (str_contains($url, '/contents/')) {
            $args['headers']['Accept'] = 'application/vnd.github.raw+json';
        }
    }
    return $args;
}, 10, 2);

// The host matches "Update URI" in style.css.
add_filter('update_themes_risyndigital.com', function ($update, array $theme, string $stylesheet) {
    if ($stylesheet !== 'risyndigital') {
        return $update;
    }
    $response = wp_remote_get(risyn_github_api('contents/style.css?ref=' . RISYN_GITHUB_BRANCH), ['timeout' => 10]);
    if (wp_remote_retrieve_response_code($response) !== 200
        || !preg_match('/^Version:\s*([\d.]+)/m', wp_remote_retrieve_body($response), $version)) {
        return $update;
    }
    preg_match('/^Requires PHP:\s*([\d.]+)/m', wp_remote_retrieve_body($response), $php);
    return [
        'theme' => $stylesheet,
        'requires_php' => $php[1] ?? '',
        'version' => $version[1],
        'url' => 'https://github.com/' . RISYN_GITHUB_REPO,
        'package' => risyn_github_api('zipball/' . RISYN_GITHUB_BRANCH),
    ];
}, 10, 3);

// GitHub names the folder after the commit; the theme folder must stay "risyndigital".
add_filter('upgrader_source_selection', function ($source, $remote_source, $upgrader, $extra = []) {
    global $wp_filesystem;
    if (is_wp_error($source) || ($extra['theme'] ?? '') !== 'risyndigital') {
        return $source;
    }
    $target = trailingslashit($remote_source) . 'risyndigital/';
    return $wp_filesystem->move($source, $target) ? $target : new WP_Error('risyn_update', 'Could not rename the theme folder.');
}, 10, 4);

add_filter('auto_update_theme', fn($update, $item) => ($item->theme ?? '') === 'risyndigital' ? true : $update, 10, 2);
