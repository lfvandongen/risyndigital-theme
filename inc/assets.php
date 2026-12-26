<?php
defined('ABSPATH') || exit;

// Contract: register an asset by theme-relative path (child override + cache busting included).
function risyn_register_asset(string $handle, string $path, array $deps = []): void
{
    $file = get_theme_file_path($path);
    if (!is_file($file)) {
        return;
    }
    if (str_ends_with($path, '.css')) {
        wp_register_style($handle, get_theme_file_uri($path), $deps, filemtime($file));
    } else {
        wp_register_script($handle, get_theme_file_uri($path), $deps, filemtime($file), ['strategy' => 'defer', 'in_footer' => true]);
    }
}

// Loaded on every page, parent structure first, then the child's design.
const RISYN_STYLES = [
    'assets/css/base.css', 'assets/css/variables.css', 'assets/css/global.css', 'assets/css/buttons.css',
    'option-pages/header/header.css', 'option-pages/footer/footer.css',
];

// The editor canvas has no header or footer, but can show any row.
const RISYN_EDITOR_STYLES = [
    'assets/css/base.css', 'assets/css/variables.css', 'assets/css/global.css', 'assets/css/buttons.css',
    'assets/css/forms.css', 'assets/css/editor.css',
];

// Contract: loads an optional feature ('slider', 'forms', 'sidebar', 'post') on the current page only.
function risyn_use(string $feature): void
{
    wp_enqueue_style("risyn-$feature");
    wp_enqueue_script("risyn-$feature");
}

add_action('init', function () {
    risyn_register_asset('risyn-swiper', 'assets/vendor/swiper/swiper-bundle.min.js');
    risyn_register_asset('risyn-slider', 'assets/js/slider.js', ['risyn-swiper']);
    risyn_register_asset('risyn-swiper', 'assets/vendor/swiper/swiper-bundle.min.css');
    risyn_register_asset('risyn-slider', 'assets/css/slider.css', ['risyn-swiper']);
    risyn_register_asset('risyn-forms', 'assets/css/forms.css');
    risyn_register_asset('risyn-post', 'assets/css/post.css');
    risyn_register_asset('risyn-sidebar', 'option-pages/sidebar/sidebar.css');
});

add_action('wp_enqueue_scripts', function () {
    foreach (RISYN_STYLES as $path) {
        $handle = 'risyn-' . basename($path, '.css');
        risyn_register_asset($handle, $path);
        wp_enqueue_style($handle);
    }
    wp_add_inline_style('risyn-base', risyn_color_css());
    if (risyn_sidebar_items()) {
        risyn_use('sidebar');
    }
    // Site-wide scripts of the child. Row scripts belong in rows/<slug>/script.js.
    foreach (risyn_files('scripts/*.js') as $path => $file) {
        $handle = 'risyn-script-' . basename($path, '.js');
        risyn_register_asset($handle, $path);
        wp_enqueue_script($handle);
    }
});

add_filter('do_shortcode_tag', function ($output, $tag) {
    if ($tag === 'ninja_form') {
        risyn_use('forms');
    }
    return $output;
}, 10, 2);

// The same stylesheets inside the editor canvas, so the preview matches the site.
// Loaded as real files: WordPress' style rewriting does not keep nested CSS intact.
add_action('enqueue_block_assets', function () {
    if (!is_admin()) {
        return;
    }
    foreach (RISYN_EDITOR_STYLES as $path) {
        $handle = 'risyn-' . basename($path, '.css');
        risyn_register_asset($handle, $path);
        wp_enqueue_style($handle);
    }
    wp_add_inline_style('risyn-base', risyn_color_css());
});

// Preloads the theme fonts; keep only used .woff2 files in assets/fonts/.
add_action('wp_head', function () {
    foreach (risyn_files('assets/fonts/*.woff2') as $path => $file) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_theme_file_uri($path)));
    }
}, 2);
