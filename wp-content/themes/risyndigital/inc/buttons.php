<?php
defined('ABSPATH') || exit;

// Contract: renders a Buttons repeater (rows with a 'link' field). 'color' becomes a CSS class.
function risyn_buttons($rows): string
{
    $html = '';
    $colors = risyn_color_choices();
    foreach (is_array($rows) ? $rows : [] as $row) {
        $link = $row['link'] ?? null;
        if (!empty($link['url'])) {
            $html .= sprintf(
                '<a class="risyn-btn %s" href="%s"%s>%s</a>',
                sanitize_html_class(isset($colors[$row['color'] ?? '']) ? $row['color'] : (string) array_key_first($colors)),
                esc_url($link['url']),
                empty($link['target']) ? '' : ' target="_blank" rel="noopener"',
                esc_html($link['title'] ?: $link['url'])
            );
        }
    }
    return $html ? "<div class=\"block button-repeater\">$html</div>" : '';
}
