<?php

if (! defined('ABSPATH')) {
    exit;
}

final class T360_Shortcodes
{
    public static function init(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'register_assets']);
        add_shortcode('t360_group', [self::class, 'render_group']);
    }

    public static function register_assets(): void
    {
        $front_css_path = T360_PLUGIN_DIR . 'assets/front.css';
        $front_js_path = T360_PLUGIN_DIR . 'assets/front.js';

        wp_register_style('pannellum-css', 'https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css', [], '2.5.6');
        wp_register_script('pannellum-js', 'https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js', [], '2.5.6', true);

        wp_register_style('t360-front', T360_PLUGIN_URL . 'assets/front.css', [], file_exists($front_css_path) ? (string) filemtime($front_css_path) : '0.1.0');
        wp_register_script('t360-front', T360_PLUGIN_URL . 'assets/front.js', ['pannellum-js'], file_exists($front_js_path) ? (string) filemtime($front_js_path) : '0.1.0', true);
    }

    public static function render_group(array $atts): string
    {
        $atts = shortcode_atts([
            'id' => 0,
        ], $atts, 't360_group');

        $group_id = absint($atts['id']);

        if ($group_id <= 0 || get_post_type($group_id) !== T360_Groups::POST_TYPE) {
            return '';
        }

        $sort_mode = T360_Groups::get_sort_mode($group_id);
        $display_mode = T360_Groups::get_display_mode($group_id);
        $group_title = get_the_title($group_id);
        $group_description = T360_Groups::get_description($group_id);
        $tours = T360_Tours::get_by_group($group_id, $sort_mode);

        $visible_tours = array_values(array_filter($tours, static function ($tour): bool {
            return T360_Tours::is_visible((int) $tour->ID);
        }));

        if (! $visible_tours) {
            return '';
        }

        wp_enqueue_style('pannellum-css');
        wp_enqueue_style('t360-front');
        wp_enqueue_script('pannellum-js');
        wp_enqueue_script('t360-front');

        ob_start();
?>
        <section class="t360-group t360-group--<?php echo esc_attr($display_mode); ?>">
            <header class="t360-group__header">
                <h2><?php echo esc_html($group_title); ?></h2>
                <?php if ($group_description !== '') : ?>
                    <div class="t360-group__description"><?php echo wp_kses_post(wpautop($group_description)); ?></div>
                <?php endif; ?>
            </header>

            <div class="t360-group__buttons">
                <?php foreach ($visible_tours as $tour) : ?>
                    <?php
                    $tour_id = (int) $tour->ID;
                    $title = get_the_title($tour_id);
                    $description = T360_Tours::get_meta($tour_id, T360_Tours::META_DESCRIPTION);
                    $panoramas = T360_Tours::get_panoramas($tour_id);
                    if (! $panoramas) {
                        continue;
                    }
                    ?>
                    <button
                        type="button"
                        class="t360-tour-btn"
                        data-t360-open
                        data-title="<?php echo esc_attr($title); ?>"
                        data-description="<?php echo esc_attr(trim(wp_strip_all_tags($description))); ?>"
                        data-panoramas="<?php echo esc_attr(wp_json_encode($panoramas)); ?>">
                        <?php echo esc_html($title); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="t360-modal" hidden>
                <div class="t360-modal__backdrop" data-t360-close></div>
                <div class="t360-modal__dialog" role="dialog" aria-modal="true" aria-label="3D тур">
                    <button type="button" class="t360-modal__close" data-t360-close>&times;</button>
                    <h3 class="t360-modal__title" data-t360-title></h3>
                    <p class="t360-modal__description" data-t360-description></p>
                    <div class="t360-modal__viewer" data-t360-viewer></div>
                    <div class="t360-modal__catalog" data-t360-catalog hidden></div>
                </div>
            </div>
        </section>
<?php

        return (string) ob_get_clean();
    }
}
