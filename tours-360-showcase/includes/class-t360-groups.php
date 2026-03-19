<?php

if (! defined('ABSPATH')) {
    exit;
}

final class T360_Groups
{
    public const POST_TYPE = 't360_group';

    private const META_DESCRIPTION = '_t360_description';
    private const META_DISPLAY_MODE = '_t360_display_mode';
    private const META_SORT_MODE = '_t360_sort_mode';

    public static function init(): void
    {
        add_action('init', [self::class, 'register_post_type']);
    }

    public static function register_post_type(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => '3D Групи',
                'singular_name' => '3D Група',
            ],
            'public' => false,
            'show_ui' => false,
            'show_in_menu' => false,
            'supports' => ['title'],
            'map_meta_cap' => true,
        ]);
    }

    public static function get_all(): array
    {
        return get_posts([
            'post_type' => self::POST_TYPE,
            'post_status' => ['publish', 'draft'],
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
    }

    public static function create_or_update(int $group_id, string $title, string $description, string $display_mode, string $sort_mode): int
    {
        $title = trim($title);

        if ($title === '') {
            return 0;
        }

        $post_data = [
            'post_type' => self::POST_TYPE,
            'post_title' => $title,
            'post_status' => 'publish',
        ];

        if ($group_id > 0) {
            $post_data['ID'] = $group_id;
            $group_id = (int) wp_update_post($post_data, true);
        } else {
            $group_id = (int) wp_insert_post($post_data, true);
        }

        if ($group_id <= 0) {
            return 0;
        }

        update_post_meta($group_id, self::META_DESCRIPTION, wp_kses_post($description));
        update_post_meta($group_id, self::META_DISPLAY_MODE, self::sanitize_display_mode($display_mode));
        update_post_meta($group_id, self::META_SORT_MODE, self::sanitize_sort_mode($sort_mode));

        return $group_id;
    }

    public static function get_description(int $group_id): string
    {
        $value = get_post_meta($group_id, self::META_DESCRIPTION, true);

        return is_string($value) ? $value : '';
    }

    public static function get_display_mode(int $group_id): string
    {
        $value = get_post_meta($group_id, self::META_DISPLAY_MODE, true);

        return self::sanitize_display_mode(is_string($value) ? $value : 'grid');
    }

    public static function get_sort_mode(int $group_id): string
    {
        $value = get_post_meta($group_id, self::META_SORT_MODE, true);

        return self::sanitize_sort_mode(is_string($value) ? $value : 'title_asc');
    }

    private static function sanitize_display_mode(string $mode): string
    {
        return in_array($mode, ['grid', 'single'], true) ? $mode : 'grid';
    }

    private static function sanitize_sort_mode(string $mode): string
    {
        $allowed = ['title_asc', 'title_desc', 'date_desc', 'date_asc', 'manual'];

        return in_array($mode, $allowed, true) ? $mode : 'title_asc';
    }
}
