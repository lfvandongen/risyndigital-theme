<?php
defined('ABSPATH') || exit;

// "Duplicate" link under pages and posts. The copy is a draft.
foreach (['page_row_actions', 'post_row_actions'] as $risyn_filter) {
    add_filter($risyn_filter, function (array $actions, WP_Post $post) {
        if (in_array($post->post_type, ['page', 'post'], true) && current_user_can('edit_post', $post->ID)) {
            $url = wp_nonce_url(admin_url("admin.php?action=risyn_duplicate&post=$post->ID"), "risyn_duplicate_$post->ID");
            $actions['risyn_duplicate'] = sprintf('<a href="%s">%s</a>', esc_url($url), esc_html__('Duplicate', 'risyndigital'));
        }
        return $actions;
    }, 10, 2);
}

add_action('admin_action_risyn_duplicate', function () {
    $id = absint($_GET['post'] ?? 0);
    check_admin_referer("risyn_duplicate_$id");
    $post = get_post($id);
    if (!$post || !in_array($post->post_type, ['page', 'post'], true) || !current_user_can('edit_post', $id)) {
        wp_die(esc_html__('You are not allowed to duplicate this.', 'risyndigital'));
    }

    $copy = wp_insert_post(wp_slash([
        'post_type' => $post->post_type,
        'post_status' => 'draft',
        'post_title' => sprintf(__('%s (copy)', 'risyndigital'), $post->post_title),
        'post_content' => $post->post_content,
        'post_excerpt' => $post->post_excerpt,
        'post_parent' => $post->post_parent,
        'menu_order' => $post->menu_order,
    ]), true);
    if (is_wp_error($copy)) {
        wp_die($copy);
    }

    foreach (get_post_meta($id) as $key => $values) {
        if (!in_array($key, ['_edit_lock', '_edit_last', '_wp_old_slug'], true)) {
            foreach ($values as $value) {
                add_post_meta($copy, $key, wp_slash(maybe_unserialize($value)));
            }
        }
    }
    foreach (get_object_taxonomies($post->post_type) as $taxonomy) {
        wp_set_object_terms($copy, wp_get_object_terms($id, $taxonomy, ['fields' => 'ids']), $taxonomy);
    }

    wp_safe_redirect(admin_url('edit.php?post_type=' . $post->post_type));
    exit;
});
