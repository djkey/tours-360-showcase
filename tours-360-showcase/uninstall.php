<?php

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$post_types = ['t360_tour', 't360_group'];

foreach ($post_types as $post_type) {
    $posts = get_posts([
        'post_type' => $post_type,
        'numberposts' => -1,
        'post_status' => 'any',
        'fields' => 'ids',
    ]);

    foreach ($posts as $post_id) {
        wp_delete_post((int) $post_id, true);
    }
}
