<?php
$logo = risyn_image(get_option('options_header_logo'), 'medium', ['alt' => get_bloginfo('name'), 'loading' => 'eager']);
$buttons = risyn_buttons(risyn_option('header_buttons'));
?>
<header>
    <div class="row risyn header row1">
        <div class="row-container">
            <div class="blocks-container">
                <div class="blocks-group branding-group">
                    <div class="block logo">
                        <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo $logo ?: esc_html(get_bloginfo('name')); ?></a>
                    </div>
                </div>

                <div class="blocks-group menu-group">
                    <?php if (has_nav_menu('primary')): ?>
                        <?php echo risyn_menu_button(); ?>
                        <nav class="block menu risyn-nav" aria-label="<?php esc_attr_e('Main menu', 'risyndigital'); ?>">
                            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_id' => 'primary-menu']); ?>
                        </nav>
                    <?php endif; ?>

                    <?php echo $buttons; ?>
                </div>
            </div>
        </div>
    </div>
</header>
<?php
get_template_part('option-pages/header/menu', null, ['logo' => $logo, 'buttons' => $buttons]);
