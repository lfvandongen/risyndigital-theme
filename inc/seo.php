<?php
defined('ABSPATH') || exit;

// Fallback only: an SEO plugin takes over completely.
add_action('wp_head', function () {
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || is_404()) {
        return;
    }

    $post = is_singular() ? get_queried_object() : null;
    $found = ['text' => [], 'image' => 0];
    if ($post && !post_password_required($post)) {
        risyn_seo_scan(parse_blocks($post->post_content), $found);
    }

    $text = $post
        ? (has_excerpt($post) ? $post->post_excerpt : implode(' ', $found['text']))
        : (is_archive() ? get_the_archive_description() : '');
    $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($text) ?: get_bloginfo('description'))));
    $description = mb_strlen($text) > 155 ? rtrim(mb_substr($text, 0, 152)) . '...' : $text;

    $image = ($post ? (get_post_thumbnail_id($post) ?: $found['image']) : 0) ?: (int) get_option('site_icon');
    $image = get_post_mime_type($image) === 'image/svg+xml' ? 0 : $image; // Social networks skip SVG.

    $tags = [
        'og:type' => $post && $post->post_type === 'post' ? 'article' : 'website',
        'og:site_name' => get_bloginfo('name'),
        'og:title' => wp_get_document_title(),
        'og:description' => $description,
        'og:url' => $post ? get_permalink($post) : home_url(add_query_arg([])),
        'og:image' => $image ? wp_get_attachment_image_url($image, 'large') : '',
    ];

    if ($description) {
        printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    }
    foreach (array_filter($tags) as $property => $content) {
        printf('<meta property="%s" content="%s">' . "\n", esc_attr($property), esc_attr($content));
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 5);

// Collects text and the first image from rows (fields ending in "text" / "image") and paragraphs.
function risyn_seo_scan(array $blocks, array &$found): void
{
    foreach ($blocks as $block) {
        foreach ($block['attrs']['data'] ?? [] as $name => $value) {
            if (str_starts_with($name, '_')) {
                continue;
            }
            if (str_ends_with($name, 'text') && is_string($value) && $value !== '') {
                $found['text'][] = $value;
            }
            if (str_ends_with($name, 'image') && !$found['image'] && is_numeric($value)) {
                $found['image'] = (int) $value;
            }
        }
        if (in_array($block['blockName'], ['core/paragraph', null], true)) {
            $found['text'][] = $block['innerHTML'];
        }
        risyn_seo_scan($block['innerBlocks'], $found);
    }
}
