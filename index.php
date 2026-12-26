<?php
// One template for pages, posts, archives, search and 404. The child may add more specific WordPress templates.
get_header();

if (is_singular()):
    while (have_posts()):
        the_post();
        // Pages show only their own rows. Posts keep their title.
        if (get_post_type() === 'post' && !preg_match('/<h1|"risyn_heading":"h1"/', get_post_field('post_content'))) {
            echo risyn_wp_row('title', '<h1>' . esc_html(get_the_title()) . '</h1>');
        }
        the_content();
    endwhile;

elseif (have_posts()):
    $title = is_search() ? esc_html(get_search_query()) : wp_kses_post(is_home() ? single_post_title('', false) ?: __('News', 'risyndigital') : get_the_archive_title());
    echo risyn_wp_row('title', "<h1>$title</h1>");

    while (have_posts()):
        the_post();
        echo risyn_wp_row('post', sprintf(
            '<article><h2><a href="%s">%s</a></h2>%s</article>',
            esc_url(get_permalink()),
            esc_html(get_the_title()),
            apply_filters('the_excerpt', get_the_excerpt())
        ));
    endwhile;

    $pagination = get_the_posts_pagination();
    echo $pagination ? risyn_wp_row('pagination', $pagination) : '';

else: ?>
    <section class="row risyn error-page row1">
        <div class="row-container">
            <div class="blocks-container">
                <div class="blocks-group text-group">
                    <div class="block text">
                        <h1><?php echo esc_html((is_404() ? risyn_option('404_title') : '') ?: __('Page not found', 'risyndigital')); ?></h1>
                        <?php echo is_404() ? (string) risyn_option('404_text') : ''; ?>
                    </div>

                    <?php echo (is_404() ? risyn_buttons(risyn_option('404_buttons')) : '')
                        ?: risyn_buttons([['link' => ['url' => home_url('/'), 'title' => __('Go to the homepage', 'risyndigital')]]]); ?>
                </div>
            </div>
        </div>
    </section>
<?php endif;

get_footer();
