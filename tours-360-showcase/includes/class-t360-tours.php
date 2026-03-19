<?php

if (! defined('ABSPATH')) {
    exit;
}

final class T360_Tours
{
    public const POST_TYPE = 't360_tour';

    public const META_GROUP_ID = '_t360_group_id';
    public const META_DESCRIPTION = '_t360_description';
    public const META_PANORAMA_URL = '_t360_panorama_url';
    public const META_PANORAMAS = '_t360_panoramas';
    public const META_VISIBLE = '_t360_visible';
    public const META_MANUAL_ORDER = '_t360_manual_order';
    public const META_INITIAL_YAW = '_t360_initial_yaw';
    public const META_INITIAL_PITCH = '_t360_initial_pitch';
    public const META_INITIAL_HFOV = '_t360_initial_hfov';
    public const META_SHOW_CONTROLS = '_t360_show_controls';
    public const META_AUTO_ROTATE = '_t360_auto_rotate';

    public static function init(): void
    {
        add_action('init', [self::class, 'register_post_type']);
    }

    public static function register_post_type(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => '3D Тури',
                'singular_name' => '3D Тур',
            ],
            'public' => false,
            'show_ui' => false,
            'show_in_menu' => false,
            'supports' => ['title', 'page-attributes'],
            'map_meta_cap' => true,
        ]);
    }

    public static function get_by_group(int $group_id, string $sort_mode = 'title_asc'): array
    {
        $query = [
            'post_type' => self::POST_TYPE,
            'post_status' => ['publish', 'draft'],
            'numberposts' => -1,
            'meta_query' => [
                [
                    'key' => self::META_GROUP_ID,
                    'value' => $group_id,
                    'compare' => '=',
                    'type' => 'NUMERIC',
                ],
            ],
        ];

        switch ($sort_mode) {
            case 'title_desc':
                $query['orderby'] = 'title';
                $query['order'] = 'DESC';
                break;

            case 'date_desc':
                $query['orderby'] = 'date';
                $query['order'] = 'DESC';
                break;

            case 'date_asc':
                $query['orderby'] = 'date';
                $query['order'] = 'ASC';
                break;

            case 'manual':
                $query['meta_key'] = self::META_MANUAL_ORDER;
                $query['orderby'] = [
                    'meta_value_num' => 'ASC',
                    'title' => 'ASC',
                ];
                break;

            case 'title_asc':
            default:
                $query['orderby'] = 'title';
                $query['order'] = 'ASC';
                break;
        }

        return get_posts($query);
    }

    public static function create_or_update(int $tour_id, array $payload): int
    {
        $title = isset($payload['title']) ? sanitize_text_field($payload['title']) : '';
        $group_id = isset($payload['group_id']) ? absint($payload['group_id']) : 0;

        if ($title === '' || $group_id <= 0) {
            return 0;
        }

        $post_data = [
            'post_type' => self::POST_TYPE,
            'post_title' => $title,
            'post_status' => 'publish',
        ];

        if ($tour_id > 0) {
            $post_data['ID'] = $tour_id;
            $tour_id = (int) wp_update_post($post_data, true);
        } else {
            $tour_id = (int) wp_insert_post($post_data, true);
        }

        if ($tour_id <= 0) {
            return 0;
        }

        update_post_meta($tour_id, self::META_GROUP_ID, $group_id);
        update_post_meta($tour_id, self::META_DESCRIPTION, isset($payload['description']) ? wp_kses_post((string) $payload['description']) : '');
        $panoramas = [];

        if (isset($payload['panoramas']) && is_array($payload['panoramas'])) {
            foreach ($payload['panoramas'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $url = isset($item['url']) ? esc_url_raw((string) $item['url']) : '';
                if ($url === '') {
                    continue;
                }

                $panoramas[] = [
                    'url' => $url,
                    'initial_yaw' => self::float_in_range($item['initial_yaw'] ?? 0, -180.0, 180.0),
                    'initial_pitch' => self::float_in_range($item['initial_pitch'] ?? 0, -90.0, 90.0),
                    'initial_hfov' => self::float_in_range($item['initial_hfov'] ?? 100, 40.0, 140.0),
                    'show_controls' => ! empty($item['show_controls']) ? '1' : '0',
                    'auto_rotate' => ! empty($item['auto_rotate']) ? '1' : '0',
                ];
            }
        }

        // Backward compatibility with the old single-panorama form payload.
        if (! $panoramas && isset($payload['panorama_url'])) {
            $legacy_url = esc_url_raw((string) $payload['panorama_url']);
            if ($legacy_url !== '') {
                $panoramas[] = [
                    'url' => $legacy_url,
                    'initial_yaw' => self::float_in_range($payload['initial_yaw'] ?? 0, -180.0, 180.0),
                    'initial_pitch' => self::float_in_range($payload['initial_pitch'] ?? 0, -90.0, 90.0),
                    'initial_hfov' => self::float_in_range($payload['initial_hfov'] ?? 100, 40.0, 140.0),
                    'show_controls' => ! empty($payload['show_controls']) ? '1' : '0',
                    'auto_rotate' => ! empty($payload['auto_rotate']) ? '1' : '0',
                ];
            }
        }

        update_post_meta($tour_id, self::META_PANORAMAS, $panoramas);

        // Keep single-panorama meta in sync for frontend compatibility.
        $primary = $panoramas ? $panoramas[0] : [
            'url' => '',
            'initial_yaw' => '0.00',
            'initial_pitch' => '0.00',
            'initial_hfov' => '100.00',
            'show_controls' => '1',
            'auto_rotate' => '0',
        ];

        update_post_meta($tour_id, self::META_PANORAMA_URL, (string) $primary['url']);
        update_post_meta($tour_id, self::META_INITIAL_YAW, (string) $primary['initial_yaw']);
        update_post_meta($tour_id, self::META_INITIAL_PITCH, (string) $primary['initial_pitch']);
        update_post_meta($tour_id, self::META_INITIAL_HFOV, (string) $primary['initial_hfov']);
        update_post_meta($tour_id, self::META_SHOW_CONTROLS, (string) $primary['show_controls']);
        update_post_meta($tour_id, self::META_AUTO_ROTATE, (string) $primary['auto_rotate']);

        if (isset($payload['manual_order'])) {
            update_post_meta($tour_id, self::META_MANUAL_ORDER, (int) $payload['manual_order']);
        } elseif (! metadata_exists('post', $tour_id, self::META_MANUAL_ORDER)) {
            update_post_meta($tour_id, self::META_MANUAL_ORDER, 0);
        }

        if (isset($payload['visible'])) {
            update_post_meta($tour_id, self::META_VISIBLE, ! empty($payload['visible']) ? '1' : '0');
        } elseif (! metadata_exists('post', $tour_id, self::META_VISIBLE)) {
            update_post_meta($tour_id, self::META_VISIBLE, '1');
        }

        return $tour_id;
    }

    public static function get_meta(int $tour_id, string $key, string $default = ''): string
    {
        $value = get_post_meta($tour_id, $key, true);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    public static function is_visible(int $tour_id): bool
    {
        return self::get_meta($tour_id, self::META_VISIBLE, '1') === '1';
    }

    public static function get_panoramas(int $tour_id): array
    {
        $raw = get_post_meta($tour_id, self::META_PANORAMAS, true);

        if (is_array($raw) && $raw) {
            $result = [];
            foreach ($raw as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $url = isset($item['url']) ? esc_url_raw((string) $item['url']) : '';
                if ($url === '') {
                    continue;
                }

                $result[] = [
                    'url' => $url,
                    'initial_yaw' => isset($item['initial_yaw']) ? (string) $item['initial_yaw'] : '0',
                    'initial_pitch' => isset($item['initial_pitch']) ? (string) $item['initial_pitch'] : '0',
                    'initial_hfov' => isset($item['initial_hfov']) ? (string) $item['initial_hfov'] : '100',
                    'show_controls' => isset($item['show_controls']) && (string) $item['show_controls'] === '0' ? '0' : '1',
                    'auto_rotate' => isset($item['auto_rotate']) && (string) $item['auto_rotate'] === '1' ? '1' : '0',
                ];
            }

            if ($result) {
                return $result;
            }
        }

        $legacy_url = self::get_meta($tour_id, self::META_PANORAMA_URL);
        if ($legacy_url === '') {
            return [];
        }

        return [[
            'url' => $legacy_url,
            'initial_yaw' => self::get_meta($tour_id, self::META_INITIAL_YAW, '0'),
            'initial_pitch' => self::get_meta($tour_id, self::META_INITIAL_PITCH, '0'),
            'initial_hfov' => self::get_meta($tour_id, self::META_INITIAL_HFOV, '100'),
            'show_controls' => self::get_meta($tour_id, self::META_SHOW_CONTROLS, '1'),
            'auto_rotate' => self::get_meta($tour_id, self::META_AUTO_ROTATE, '0'),
        ]];
    }

    public static function get_group_id(int $tour_id): int
    {
        return (int) get_post_meta($tour_id, self::META_GROUP_ID, true);
    }

    private static function float_in_range($value, float $min, float $max): string
    {
        $float = (float) $value;
        $float = max($min, min($max, $float));

        return sprintf('%.2f', $float);
    }
}
