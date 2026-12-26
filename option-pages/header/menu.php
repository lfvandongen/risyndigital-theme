<?php
// Mobile menu with unlimited submenu levels. Args (HTML): logo, buttons, languages.
defined('ABSPATH') || exit;

if (!risyn_has_mobile_menu()) {
    return;
}

$toggle = function ($output, $item, $depth, $menu) {
    if (($menu->menu_id ?? '') !== 'drawer-menu' || !in_array('menu-item-has-children', (array) $item->classes, true)) {
        return $output;
    }
    $label = sprintf(__('Submenu of %s', 'risyndigital'), wp_strip_all_tags($item->title));
    return $output . '<button type="button" class="submenu-toggle" aria-expanded="false" aria-label="' . esc_attr($label) . '"></button>';
};
add_filter('walker_nav_menu_start_el', $toggle, 10, 4);
?>
<dialog id="menu-drawer" class="menu-drawer" aria-label="<?php esc_attr_e('Menu', 'risyndigital'); ?>">
    <div class="drawer-panel">
        <div class="drawer-head">
            <a class="drawer-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo ($args['logo'] ?? '') ?: esc_html(get_bloginfo('name')); ?></a>
            <button type="button" class="drawer-close" aria-label="<?php esc_attr_e('Close menu', 'risyndigital'); ?>" autofocus></button>
        </div>

        <nav class="drawer-nav" aria-label="<?php esc_attr_e('Main menu', 'risyndigital'); ?>">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_id' => 'drawer-menu', 'menu_class' => 'drawer-menu']); ?>
        </nav>

        <div class="drawer-foot row">
            <?php echo $args['buttons'] ?? ''; ?>
            <?php if (!empty($args['languages'])): ?>
                <div class="block language-switcher"><?php echo $args['languages']; ?></div>
            <?php endif; ?>
        </div>
    </div>
</dialog>
<?php
remove_filter('walker_nav_menu_start_el', $toggle, 10);
