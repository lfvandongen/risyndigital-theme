<?php
$text = fn(string $name): string => (string) risyn_option($name);
$rows = fn(string $name): array => is_array($value = risyn_option($name)) ? array_filter($value, fn($row) => !empty($row['link']['url'])) : [];
$label = fn(array $link): string => esc_html($link['title'] ?: $link['url']);

$left = $text('footer_top_left_text');
$middle = $text('footer_top_middle_text');
$right = $text('footer_top_right_text');
$company = $text('footer_bottom_text');
$contacts = $rows('footer_top_left_repeater');

$socials = '';
foreach ($rows('footer_top_right_repeater') as $item) {
    if ($icon = risyn_icon($item['icon'] ?? 0)) {
        $socials .= risyn_link($item['link'], $icon, ['aria-label' => $item['link']['title'] ?: $item['link']['url']]);
    }
}

$bottom = $company ? ['&copy; ' . esc_html(wp_date('Y') . ' ' . $company)] : [];
foreach ($rows('footer_bottom_repeater') as $item) {
    $bottom[] = risyn_link($item['link'], $label($item['link']));
}
?>
<footer>
<?php if ($left || $middle || $right || $contacts || $socials): ?>
    <div class="row risyn footer row1">
        <div class="row-container">
            <div class="blocks-container">
                <div class="blocks-group text-group contact">
                    <?php if ($left): ?>
                        <div class="block text"><?php echo $left; ?></div>
                    <?php endif; ?>

                    <?php if ($contacts): ?>
                        <div class="block repeater">
                            <?php foreach ($contacts as $item): ?>
                                <div class="inner-block link">
                                    <?php echo risyn_icon($item['icon'] ?? 0) . risyn_link($item['link'], $label($item['link'])); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="blocks-group text-group sitemap">
                    <?php if ($middle): ?>
                        <div class="block text"><?php echo $middle; ?></div>
                    <?php endif; ?>
                </div>

                <div class="blocks-group text-group socials">
                    <?php if ($right): ?>
                        <div class="block text"><?php echo $right; ?></div>
                    <?php endif; ?>

                    <?php if ($socials): ?>
                        <div class="block icon-repeater"><?php echo $socials; ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($bottom): ?>
    <div class="row risyn footer row2">
        <div class="row-container">
            <div class="blocks-container">
                <div class="blocks-group text-group">
                    <div class="block text">
                        <p><?php echo implode(' <span aria-hidden="true">|</span> ', $bottom); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</footer>
