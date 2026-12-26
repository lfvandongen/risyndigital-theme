<?php
defined('ABSPATH') || exit;

const RISYN_IMAGE_MAX_EDGE = 3840;

// Contract: responsive <img> from an attachment ID or ACF image array. Pass ['loading' => 'eager', 'fetchpriority' => 'high'] for the LCP image.
function risyn_image($image, string $size = 'large', array $attrs = []): string
{
    $id = (int) (is_array($image) ? ($image['ID'] ?? 0) : $image);
    return $id ? wp_get_attachment_image($id, $size, false, $attrs) : '';
}

add_filter('big_image_size_threshold', fn() => RISYN_IMAGE_MAX_EDGE);
add_filter('max_srcset_image_width', fn() => RISYN_IMAGE_MAX_EDGE);
add_filter('upload_size_limit', fn($size) => max($size, 64 * MB_IN_BYTES));
add_action('after_setup_theme', fn() => add_image_size('risyn-2880', 2880, 2880));

// Some servers report AVIF support but write empty files, so each format is test-encoded once.
function risyn_can_encode(string $mime): bool
{
    if (!function_exists('imagecreatetruecolor') || !wp_image_editor_supports(['mime_type' => $mime])) {
        return false;
    }
    $base = get_temp_dir() . 'risyn-' . wp_generate_password(8, false);
    imagepng(imagecreatetruecolor(32, 32), "$base.png");
    $editor = wp_get_image_editor("$base.png");
    $saved = is_wp_error($editor) ? $editor : $editor->save("$base.out", $mime);
    $path = is_wp_error($saved) ? '' : $saved['path'];
    clearstatcache();
    $ok = $path && is_file($path) && filesize($path) > 0 && wp_get_image_mime($path) === $mime;
    foreach (array_filter(["$base.png", $path]) as $file) {
        wp_delete_file($file);
    }
    return $ok;
}

// Resized copies become AVIF, or WebP when the server cannot write AVIF.
add_filter('image_editor_output_format', function (array $formats) {
    static $probing = false;
    if ($probing) {
        return $formats;
    }
    $target = get_transient('risyn_image_format');
    if ($target === false) {
        $probing = true;
        $target = risyn_can_encode('image/avif') ? 'image/avif' : (risyn_can_encode('image/webp') ? 'image/webp' : 'none');
        $probing = false;
        set_transient('risyn_image_format', $target, WEEK_IN_SECONDS);
    }
    if ($target !== 'none') {
        foreach (['image/jpeg', 'image/png', 'image/heic', 'image/heif', 'image/webp'] as $source) {
            if ($source !== $target) {
                $formats[$source] = $target;
            }
        }
    }
    return $formats;
});

add_filter('wp_editor_set_quality', function ($quality, $mime = '') {
    return ['image/avif' => 78, 'image/webp' => 88, 'image/jpeg' => 90][$mime] ?? $quality;
}, 20, 2);

// SVG icons: only users who may post raw HTML, and files containing anything active are refused.
add_filter('upload_mimes', function (array $mimes) {
    if (current_user_can('unfiltered_html')) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
});
add_filter('wp_check_filetype_and_ext', function (array $data, $file, $filename) {
    if (str_ends_with(strtolower($filename), '.svg') && current_user_can('unfiltered_html')) {
        return ['ext' => 'svg', 'type' => 'image/svg+xml', 'proper_filename' => $data['proper_filename']];
    }
    return $data;
}, 10, 3);
add_filter('wp_handle_upload_prefilter', function (array $file) {
    if (str_ends_with(strtolower($file['name']), '.svg')
        && preg_match('/<script|<foreignObject|<!ENTITY|\son[a-z]+\s*=|javascript:|href\s*=\s*["\']\s*(https?:|data:|\/\/)/i', (string) file_get_contents($file['tmp_name']))) {
        $file['error'] = __('This SVG contains scripts or external links and is not allowed.', 'risyndigital');
    }
    return $file;
});

// Limits what can be uploaded.
add_filter('wp_handle_upload_prefilter', function (array $file) {
    $allowed = apply_filters('risyn_upload_extensions', [
        'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp', 'avif', 'heic', 'heif', 'svg', 'pdf', 'zip', 'mp3', 'mp4',
    ]);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed, true)) {
        /* translators: %s: list of file extensions */
        $file['error'] = sprintf(__('This file type is not allowed. Allowed: %s', 'risyndigital'), implode(', ', $allowed));
    }
    return $file;
});

// Sharper resized copies: full colour resolution for JPEG and AVIF, progressive JPEG.
add_filter('wp_image_editors', function (array $editors) {
    if (!class_exists('WP_Image_Editor_Imagick')) {
        return $editors;
    }
    if (!class_exists('Risyn_Image_Editor')) {
        class Risyn_Image_Editor extends WP_Image_Editor_Imagick
        {
            protected function _save($image, $filename = null, $mime_type = null)
            {
                [, , $mime] = $this->get_output_format($filename, $mime_type);
                try {
                    if ($mime === 'image/jpeg') {
                        $image->setSamplingFactors(['1x1', '1x1', '1x1']);
                        $image->setInterlaceScheme(Imagick::INTERLACE_PLANE);
                    } elseif ($mime === 'image/avif') {
                        $image->setOption('heic:chroma', '444');
                    }
                } catch (Exception $exception) {
                    // Not supported by this ImageMagick build.
                }
                return parent::_save($image, $filename, $mime_type);
            }
        }
    }
    return array_values(array_unique(array_merge(['Risyn_Image_Editor'], $editors)));
});

// An icon field: SVG files are printed inline so CSS can color them, other images as <img>.
function risyn_icon($icon): string
{
    $id = (int) (is_array($icon) ? ($icon['ID'] ?? 0) : $icon);
    $file = $id ? get_attached_file($id) : '';
    if ($file && str_ends_with(strtolower($file), '.svg') && is_file($file)) {
        return risyn_svg($file);
    }
    return risyn_image($id, 'thumbnail', ['alt' => '']);
}

function risyn_svg(string $file): string
{
    $svg = is_file($file) ? strstr((string) file_get_contents($file), '<svg') : '';
    return $svg ? preg_replace('/<svg/', '<svg aria-hidden="true" focusable="false"', $svg, 1) : '';
}

// Prints an <a> from an ACF link field. $content must already be safe HTML.
function risyn_link(array $link, string $content, array $attributes = []): string
{
    if (!empty($link['target'])) {
        $attributes += ['target' => '_blank', 'rel' => 'noopener'];
    }

    $html = '';
    foreach ($attributes as $name => $value) {
        $html .= sprintf(' %s="%s"', $name, esc_attr($value));
    }

    return sprintf('<a href="%s"%s>%s</a>', esc_url($link['url'] ?? ''), $html, $content);
}
