<?php
$links = '';

foreach (risyn_sidebar_items() as $item) {
    $link = $item['link'] ?? null;
    $icon = risyn_image($item['icon'] ?? 0, 'thumbnail', ['alt' => '']);

    if ($icon && !empty($link['url'])) {
        $links .= risyn_link($link, $icon, ['aria-label' => $link['title'] ?: $link['url'], 'title' => $link['title'] ?: $link['url']]);
    }
}

if ($links) {
    printf('<aside class="sidebar risyn" aria-label="%s">%s</aside>', esc_attr__('Quick links', 'risyndigital'), $links);
}
