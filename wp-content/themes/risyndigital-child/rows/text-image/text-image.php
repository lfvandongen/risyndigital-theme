<?php
// Content
$image = risyn_image(get_field('risyn_image'), 'large', ['sizes' => '(min-width: 52rem) 50vw, 100vw']);
$title = get_field('risyn_title');
$text = get_field('risyn_text');
$buttons = risyn_buttons(get_field('risyn_buttons'));
$form = (int) get_field('risyn_form');

// Settings
$reverse = get_field('risyn_image_side') === 'right' ? ' reverse' : '';
$has_text = $title || $text || $buttons || $form;

?>

<?php if ($image || $has_text): ?>
    <section class="<?php echo esc_attr($row_class); ?>">
        <?php if ($row_id): ?>
            <div class="scrollto" id="<?php echo esc_attr($row_id); ?>"></div>
        <?php endif; ?>

        <div class="row-container">
            <div class="blocks-container<?php echo $reverse; ?>">
                <?php if ($image): ?>
                    <div class="blocks-group image-group">
                        <div class="block image">
                            <?php echo $image; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($has_text): ?>
                    <div class="blocks-group text-group">
                        <?php if ($title): ?>
                            <div class="block title">
                                <<?php echo $title_tag; ?>><?php echo esc_html($title); ?></<?php echo $title_tag; ?>>
                            </div>
                        <?php endif; ?>

                        <?php if ($text): ?>
                            <div class="block text">
                                <?php echo $text; ?>
                            </div>
                        <?php endif; ?>

                        <?php echo $buttons; ?>

                        <?php if ($form && shortcode_exists('ninja_form')): ?>
                            <div class="block form">
                                <?php echo do_shortcode("[ninja_form id=$form]"); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php elseif ($is_preview): ?>
    <p><?php esc_html_e('Fill in this row.', 'risyndigital'); ?></p>
<?php endif; ?>
