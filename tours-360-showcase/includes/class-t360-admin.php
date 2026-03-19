<?php

if (! defined('ABSPATH')) {
    exit;
}

final class T360_Admin
{
    private const PAGE_SLUG = 't360-groups';
    private const GROUP_PAGE_SLUG = 't360-group';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_menu']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);

        add_action('admin_post_t360_save_group', [self::class, 'handle_save_group']);
        add_action('admin_post_t360_save_tour', [self::class, 'handle_save_tour']);

        add_action('wp_ajax_t360_toggle_visibility', [self::class, 'ajax_toggle_visibility']);
        add_action('wp_ajax_t360_reorder_tours', [self::class, 'ajax_reorder_tours']);
        add_action('wp_ajax_t360_delete_tour', [self::class, 'ajax_delete_tour']);
        add_action('wp_ajax_t360_delete_group', [self::class, 'ajax_delete_group']);
    }

    public static function register_menu(): void
    {
        add_menu_page(
            '3D Тури',
            '3D Тури',
            'edit_posts',
            self::PAGE_SLUG,
            [self::class, 'render_page'],
            'dashicons-camera',
            27
        );

        add_submenu_page(
            null,
            'Група 3D турів',
            'Група 3D турів',
            'edit_posts',
            self::GROUP_PAGE_SLUG,
            [self::class, 'render_group_page']
        );
    }

    public static function enqueue_assets(): void
    {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        if (! in_array($page, [self::PAGE_SLUG, self::GROUP_PAGE_SLUG], true)) {
            return;
        }

        $admin_css_path = T360_PLUGIN_DIR . 'assets/admin.css';
        $admin_js_path = T360_PLUGIN_DIR . 'assets/admin.js';
        $admin_css_ver = is_readable($admin_css_path) ? (string) filemtime($admin_css_path) : '0.1.0';
        $admin_js_ver = is_readable($admin_js_path) ? (string) filemtime($admin_js_path) : '0.1.0';

        wp_enqueue_style('t360-admin', T360_PLUGIN_URL . 'assets/admin.css', [], $admin_css_ver);
        wp_enqueue_script('jquery-ui-sortable');

        if ($page === self::GROUP_PAGE_SLUG) {
            wp_enqueue_media();
            wp_enqueue_style('pannellum', 'https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css', [], '2.5.6');
            wp_enqueue_script('pannellum', 'https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js', [], '2.5.6', true);
        }

        wp_enqueue_script('t360-admin', T360_PLUGIN_URL . 'assets/admin.js', ['jquery', 'jquery-ui-sortable'], $admin_js_ver, true);
        wp_localize_script('t360-admin', 't360Admin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('t360_admin_ajax'),
        ]);
    }

    public static function handle_save_group(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_die('Недостатньо прав.');
        }

        check_admin_referer('t360_save_group');

        $group_id = isset($_POST['group_id']) ? absint(wp_unslash($_POST['group_id'])) : 0;
        $title = isset($_POST['group_title']) ? sanitize_text_field(wp_unslash($_POST['group_title'])) : '';
        $description = isset($_POST['group_description']) ? wp_kses_post(wp_unslash($_POST['group_description'])) : '';
        $display_mode = isset($_POST['display_mode']) ? sanitize_key(wp_unslash($_POST['display_mode'])) : 'grid';
        $sort_mode = isset($_POST['sort_mode']) ? sanitize_key(wp_unslash($_POST['sort_mode'])) : 'title_asc';

        $saved_id = T360_Groups::create_or_update($group_id, $title, $description, $display_mode, $sort_mode);

        $redirect = add_query_arg(
            $saved_id > 0
                ? [
                    'page' => self::GROUP_PAGE_SLUG,
                    'group_id' => $saved_id,
                    't360_notice' => 'group_saved',
                ]
                : [
                    'page' => self::PAGE_SLUG,
                    't360_notice' => 'group_error',
                ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    public static function handle_save_tour(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_die('Недостатньо прав.');
        }

        check_admin_referer('t360_save_tour');

        $tour_id = isset($_POST['tour_id']) ? absint(wp_unslash($_POST['tour_id'])) : 0;
        $group_id = isset($_POST['group_id']) ? absint(wp_unslash($_POST['group_id'])) : 0;

        $panoramas = self::build_panoramas_payload_from_request();

        $saved_id = T360_Tours::create_or_update($tour_id, [
            'group_id' => $group_id,
            'title' => isset($_POST['tour_title']) ? sanitize_text_field(wp_unslash($_POST['tour_title'])) : '',
            'description' => isset($_POST['tour_description']) ? wp_kses_post(wp_unslash($_POST['tour_description'])) : '',
            'panoramas' => $panoramas,
        ]);

        $redirect = add_query_arg(
            [
                'page' => self::GROUP_PAGE_SLUG,
                'group_id' => $group_id,
                't360_notice' => $saved_id > 0 ? 'tour_saved' : 'tour_error',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    public static function ajax_toggle_visibility(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        check_ajax_referer('t360_admin_ajax', 'nonce');

        $tour_id = isset($_POST['tour_id']) ? absint(wp_unslash($_POST['tour_id'])) : 0;
        $visible = isset($_POST['visible']) && wp_unslash($_POST['visible']) === '1' ? '1' : '0';

        if ($tour_id <= 0 || get_post_type($tour_id) !== T360_Tours::POST_TYPE) {
            wp_send_json_error(['message' => 'invalid_tour'], 400);
        }

        update_post_meta($tour_id, T360_Tours::META_VISIBLE, $visible);
        wp_send_json_success(['visible' => $visible]);
    }

    public static function ajax_reorder_tours(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        check_ajax_referer('t360_admin_ajax', 'nonce');

        $group_id = isset($_POST['group_id']) ? absint(wp_unslash($_POST['group_id'])) : 0;
        $ordered_ids = isset($_POST['ordered_ids']) ? (array) $_POST['ordered_ids'] : [];

        if ($group_id <= 0 || ! $ordered_ids) {
            wp_send_json_error(['message' => 'invalid_payload'], 400);
        }

        $index = 1;

        foreach ($ordered_ids as $raw_id) {
            $tour_id = absint($raw_id);

            if ($tour_id <= 0 || get_post_type($tour_id) !== T360_Tours::POST_TYPE) {
                continue;
            }

            if (T360_Tours::get_group_id($tour_id) !== $group_id) {
                continue;
            }

            update_post_meta($tour_id, T360_Tours::META_MANUAL_ORDER, $index);
            $index++;
        }

        wp_send_json_success(['saved' => true]);
    }

    public static function ajax_delete_tour(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        check_ajax_referer('t360_admin_ajax', 'nonce');

        $tour_id = isset($_POST['tour_id']) ? absint(wp_unslash($_POST['tour_id'])) : 0;

        if ($tour_id <= 0 || get_post_type($tour_id) !== T360_Tours::POST_TYPE) {
            wp_send_json_error(['message' => 'invalid_tour'], 400);
        }

        $result = wp_delete_post($tour_id, true);

        if (! $result) {
            wp_send_json_error(['message' => 'delete_failed'], 500);
        }

        wp_send_json_success(['deleted' => $tour_id]);
    }

    public static function ajax_delete_group(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        check_ajax_referer('t360_admin_ajax', 'nonce');

        $group_id = isset($_POST['group_id']) ? absint(wp_unslash($_POST['group_id'])) : 0;

        if ($group_id <= 0 || get_post_type($group_id) !== T360_Groups::POST_TYPE) {
            wp_send_json_error(['message' => 'invalid_group'], 400);
        }

        $tours = T360_Tours::get_by_group($group_id, 'manual');

        foreach ($tours as $tour) {
            wp_delete_post((int) $tour->ID, true);
        }

        $result = wp_delete_post($group_id, true);

        if (! $result) {
            wp_send_json_error(['message' => 'delete_failed'], 500);
        }

        wp_send_json_success(['deleted' => $group_id]);
    }

    public static function render_page(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_die('Недостатньо прав.');
        }

        $groups = T360_Groups::get_all();
?>
        <div class="wrap t360-admin-wrap">
            <h1>3D Тури</h1>
            <?php self::render_notice(); ?>

            <div class="t360-toolbar">
                <button type="button" class="button button-primary" data-t360-open-group-create>Додати категорію</button>
            </div>

            <h2>Каталог категорій</h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Назва</th>
                        <th>Шорткод</th>
                        <th>Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! $groups) : ?>
                        <tr>
                            <td colspan="3">Категорій ще немає.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($groups as $group) : ?>
                            <?php $gid = (int) $group->ID; ?>
                            <tr>
                                <td><?php echo esc_html($group->post_title); ?></td>
                                <td><code><?php echo esc_html(sprintf('[t360_group id="%d"]', $gid)); ?></code></td>
                                <td class="t360-actions-cell">
                                    <a class="button button-primary" href="<?php echo esc_url(self::get_group_page_url($gid)); ?>">Тури</a>
                                    <button class="t360-row-delete-btn" type="button" data-t360-delete-group data-group-id="<?php echo esc_attr((string) $gid); ?>" data-group-title="<?php echo esc_attr($group->post_title); ?>"><span class="dashicons dashicons-trash"></span></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php self::render_group_create_modal(); ?>
        </div>
    <?php
    }

    public static function render_group_page(): void
    {
        if (! current_user_can('edit_posts')) {
            wp_die('Недостатньо прав.');
        }

        $group_id = isset($_GET['group_id']) ? absint(wp_unslash($_GET['group_id'])) : 0;
        $group = $group_id > 0 ? get_post($group_id) : null;

        if (! $group instanceof \WP_Post || $group->post_type !== T360_Groups::POST_TYPE) {
            wp_die('Категорію не знайдено.');
        }

        $display_mode = T360_Groups::get_display_mode($group_id);
        $sort_mode = T360_Groups::get_sort_mode($group_id);
        $description = T360_Groups::get_description($group_id);
        $tours = T360_Tours::get_by_group($group_id, $sort_mode);
        $manual_sort = $sort_mode === 'manual';
    ?>
        <div class="wrap t360-admin-wrap">
            <p><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG)); ?>">&larr; До категорій</a></p>
            <h1><?php echo esc_html($group->post_title); ?></h1>
            <?php self::render_notice(); ?>

            <div class="t360-group-layout">
                <div class="t360-group-layout__main">
                    <div class="t360-toolbar">
                        <button type="button" class="button button-primary" data-t360-open-tour-modal data-mode="create" data-group-id="<?php echo esc_attr((string) $group_id); ?>">Додати тур</button>
                    </div>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th style="width:36px;">#</th>
                                <th>Назва</th>
                                <th>Видимість</th>
                                <th>Дії</th>
                            </tr>
                        </thead>
                        <tbody class="t360-tours-table-body <?php echo $manual_sort ? 'is-manual-sort' : ''; ?>" data-group-id="<?php echo esc_attr((string) $group_id); ?>">
                            <?php if (! $tours) : ?>
                                <tr>
                                    <td colspan="4">Турів ще немає.</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($tours as $tour) : ?>
                                    <?php
                                    $tid = (int) $tour->ID;
                                    $visible = T360_Tours::is_visible($tid);
                                    ?>
                                    <tr data-tour-id="<?php echo esc_attr((string) $tid); ?>">
                                        <td><span class="t360-drag-handle">&#x2630;</span></td>
                                        <td><?php echo esc_html($tour->post_title); ?></td>
                                        <td>
                                            <label class="checkbox-ios">
                                                <input type="checkbox" data-t360-toggle-visibility data-tour-id="<?php echo esc_attr((string) $tid); ?>" <?php checked($visible); ?>>
                                                <span class="checkbox-ios-switch"></span>
                                            </label>
                                        </td>
                                        <td class="t360-actions-cell">
                                            <button type="button" class="button" data-t360-open-tour-modal
                                                data-mode="edit"
                                                data-tour-id="<?php echo esc_attr((string) $tid); ?>"
                                                data-tour-title="<?php echo esc_attr($tour->post_title); ?>"
                                                data-tour-description="<?php echo esc_attr(T360_Tours::get_meta($tid, T360_Tours::META_DESCRIPTION)); ?>"
                                                data-panoramas-json="<?php echo esc_attr(wp_json_encode(T360_Tours::get_panoramas($tid))); ?>">Редагувати</button>
                                            <button type="button" class="t360-row-delete-btn" data-t360-delete-tour data-tour-id="<?php echo esc_attr((string) $tid); ?>" data-tour-title="<?php echo esc_attr($tour->post_title); ?>"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div><!-- /.t360-group-layout__main -->

                <aside class="t360-group-layout__side">
                    <div class="postbox t360-settings-box">
                        <div class="postbox-header">
                            <h2 class="hndle">Налаштування</h2>
                        </div>
                        <div class="inside">
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('t360_save_group'); ?>
                                <input type="hidden" name="action" value="t360_save_group">
                                <input type="hidden" name="group_id" value="<?php echo esc_attr((string) $group_id); ?>">

                                <div class="t360-settings-block">
                                    <p class="t360-settings-label">Шорткод</p>
                                    <p class="t360-settings-value"><code><?php echo esc_html(sprintf('[t360_group id="%d"]', $group_id)); ?></code></p>
                                </div>

                                <input type="hidden" name="group_title" value="<?php echo esc_attr($group->post_title); ?>">

                                <div class="t360-settings-block">
                                    <p class="t360-settings-label">Відображення</p>
                                    <label class="t360-radio-option"><input type="radio" name="display_mode" value="grid" <?php checked($display_mode, 'grid'); ?>> Сітка</label>
                                    <label class="t360-radio-option"><input type="radio" name="display_mode" value="single" <?php checked($display_mode, 'single'); ?>> Один у рядку</label>
                                </div>

                                <div class="t360-settings-block">
                                    <p class="t360-settings-label">Сортування</p>
                                    <label class="t360-radio-option"><input type="radio" name="sort_mode" value="title_asc" <?php checked($sort_mode, 'title_asc'); ?>> А-Я</label>
                                    <label class="t360-radio-option"><input type="radio" name="sort_mode" value="title_desc" <?php checked($sort_mode, 'title_desc'); ?>> Я-А</label>
                                    <label class="t360-radio-option"><input type="radio" name="sort_mode" value="date_desc" <?php checked($sort_mode, 'date_desc'); ?>> Нові спочатку</label>
                                    <label class="t360-radio-option"><input type="radio" name="sort_mode" value="date_asc" <?php checked($sort_mode, 'date_asc'); ?>> Старі спочатку</label>
                                    <label class="t360-radio-option"><input type="radio" name="sort_mode" value="manual" <?php checked($sort_mode, 'manual'); ?>> Ручне</label>
                                </div>

                                <p class="submit"><button type="submit" class="button button-primary">Зберегти</button></p>
                            </form>
                        </div>
                    </div>
                </aside>
            </div>

            <?php self::render_group_create_modal(); ?>
            <?php self::render_tour_modal($group_id); ?>
        </div>
    <?php
    }

    private static function render_group_create_modal(): void
    {
    ?>
        <div class="t360-modal" id="t360-group-create-modal" hidden>
            <div class="t360-modal__backdrop" data-t360-close-modal></div>
            <div class="t360-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="t360-group-create-title">
                <div class="t360-modal__header">
                    <h2 id="t360-group-create-title">Додати категорію</h2>
                    <button type="button" class="t360-modal__close" data-t360-close-modal>&times;</button>
                </div>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('t360_save_group'); ?>
                    <input type="hidden" name="action" value="t360_save_group">
                    <input type="hidden" name="group_id" value="0">
                    <input type="hidden" name="display_mode" value="grid">
                    <input type="hidden" name="sort_mode" value="title_asc">

                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="t360-group-create-name">Назва категорії</label></th>
                            <td><input type="text" class="regular-text" name="group_title" id="t360-group-create-name" required></td>
                        </tr>
                    </table>

                    <p class="submit"><button type="submit" class="button button-primary">Зберегти категорію</button></p>
                </form>
            </div>
        </div>
    <?php
    }

    private static function render_tour_modal(int $group_id): void
    {
    ?>
        <div class="t360-modal" id="t360-tour-modal" hidden>
            <div class="t360-modal__backdrop" data-t360-close-modal></div>
            <div class="t360-modal__dialog">
                <div class="t360-modal__header">
                    <h2 id="t360-tour-modal-title">Додати тур</h2>
                    <button type="button" class="t360-modal__close" data-t360-close-modal>&times;</button>
                </div>

                <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('t360_save_tour'); ?>
                    <input type="hidden" name="action" value="t360_save_tour">
                    <input type="hidden" name="tour_id" id="t360-tour-id" value="0">
                    <input type="hidden" name="group_id" id="t360-group-id" value="<?php echo esc_attr((string) $group_id); ?>">
                    <input type="hidden" name="panoramas_json" id="t360-panoramas-json" value="[]">
                    <input type="file" name="panorama_files[]" id="t360-panorama-files" accept="image/*" multiple hidden>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="t360-tour-title">Назва туру</label></th>
                            <td><input id="t360-tour-title" name="tour_title" type="text" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th><label for="t360-tour-description">Опис (опціонально)</label></th>
                            <td><textarea id="t360-tour-description" name="tour_description" class="large-text" rows="3"></textarea></td>
                        </tr>
                    </table>

                    <div class="t360-panorama-picker" id="t360-panorama-picker">
                        <p class="t360-panorama-picker__hint">Перетягуйте файл сюди, завантажуйте з комп'ютера або виберайте з медіатеки.</p>
                        <div class="t360-panorama-picker__actions">
                            <button type="button" class="button button-primary" id="t360-panorama-upload">Завантажити</button>
                            <button type="button" class="button" id="t360-panorama-media-btn">Медіатека</button>
                            <button type="button" class="button" id="t360-panorama-url-btn">Вставити URL</button>
                        </div>
                        <p id="t360-panorama-name" class="description">Можна додати одразу декілька зображень.</p>
                    </div>

                    <div id="t360-panorama-items" class="t360-panorama-items"></div>

                    <template id="t360-panorama-item-template">
                        <div class="t360-panorama-item" data-panorama-item>
                            <div class="t360-panorama-item__head">
                                <strong data-panorama-label>Панорама</strong>
                                <button type="button" class="t360-row-delete-btn" data-panorama-remove title="Прибрати панораму"><span class="dashicons dashicons-trash"></span></button>
                            </div>
                            <div class="t360-admin-preview-wrap is-visible">
                                <div class="t360-admin-preview" data-panorama-viewer></div>
                            </div>
                            <div class="t360-panorama-item__options">
                                <label class="checkbox-ios">
                                    <input type="checkbox" data-panorama-controls checked>
                                    <span class="checkbox-ios-switch"></span>
                                </label>
                                <span>Показувати інструменти</span>
                                <label class="checkbox-ios" style="margin-left:16px;">
                                    <input type="checkbox" data-panorama-autorotate>
                                    <span class="checkbox-ios-switch"></span>
                                </label>
                                <span>Автообертання</span>
                            </div>
                            <p class="description" data-panorama-state>Поверніть панораму в потрібне положення. Збереження відбувається автоматично.</p>
                        </div>
                    </template>

                    <div class="t360-modal__footer">
                        <?php submit_button('Зберегти кімнату', 'primary', 'submit', false); ?>
                    </div>
                </form>
            </div>
        </div>
<?php
    }

    private static function build_panoramas_payload_from_request(): array
    {
        $result = [];
        $request_items = [];

        if (isset($_POST['panoramas_json'])) {
            $raw = wp_unslash($_POST['panoramas_json']);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) {
                $request_items = $decoded;
            }
        }

        if (! function_exists('media_handle_upload')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        $uploaded_urls = [];
        if (isset($_FILES['panorama_files']) && is_array($_FILES['panorama_files']['name'])) {
            $count = count($_FILES['panorama_files']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ((string) $_FILES['panorama_files']['name'][$i] === '') {
                    continue;
                }

                $single = [
                    'name' => $_FILES['panorama_files']['name'][$i],
                    'type' => $_FILES['panorama_files']['type'][$i],
                    'tmp_name' => $_FILES['panorama_files']['tmp_name'][$i],
                    'error' => $_FILES['panorama_files']['error'][$i],
                    'size' => $_FILES['panorama_files']['size'][$i],
                ];

                $_FILES['t360_single_panorama'] = $single;
                $attachment_id = media_handle_upload('t360_single_panorama', 0);
                if (! is_wp_error($attachment_id)) {
                    $url = wp_get_attachment_url($attachment_id);
                    if ($url) {
                        $uploaded_urls[$i] = esc_url_raw($url);
                    }
                }
            }
            unset($_FILES['t360_single_panorama']);
        }

        $used_upload_indexes = [];

        foreach ($request_items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $url = '';
            $source = isset($item['source']) ? sanitize_key((string) $item['source']) : 'url';
            $raw_url = isset($item['url']) ? esc_url_raw((string) $item['url']) : '';

            if ($source === 'upload') {
                $upload_index = isset($item['upload_index']) ? absint($item['upload_index']) : -1;
                if ($upload_index >= 0 && isset($uploaded_urls[$upload_index])) {
                    $url = $uploaded_urls[$upload_index];
                    $used_upload_indexes[$upload_index] = true;
                }

                if ($url === '') {
                    foreach ($uploaded_urls as $idx => $uploaded_url) {
                        if (! isset($used_upload_indexes[$idx])) {
                            $url = $uploaded_url;
                            $used_upload_indexes[$idx] = true;
                            break;
                        }
                    }
                }
            } else {
                if ($raw_url !== '' && preg_match('/^blob:/i', $raw_url)) {
                    foreach ($uploaded_urls as $idx => $uploaded_url) {
                        if (! isset($used_upload_indexes[$idx])) {
                            $url = $uploaded_url;
                            $used_upload_indexes[$idx] = true;
                            break;
                        }
                    }
                } elseif ($raw_url !== '' && preg_match('/^https?:\/\//i', $raw_url)) {
                    $tmp_file = download_url($raw_url);
                    if (! is_wp_error($tmp_file)) {
                        $file_array = [
                            'name' => wp_basename(parse_url($raw_url, PHP_URL_PATH) ?: 'panorama.jpg'),
                            'tmp_name' => $tmp_file,
                        ];

                        $attachment_id = media_handle_sideload($file_array, 0);
                        if (! is_wp_error($attachment_id)) {
                            $media_url = wp_get_attachment_url($attachment_id);
                            $url = $media_url ? esc_url_raw($media_url) : '';
                        } else {
                            @unlink($tmp_file); // phpcs:ignore WordPress.PHP.NoSilencedErrors
                        }
                    }

                    if ($url === '') {
                        // Fallback to direct URL when sideload is unavailable on hosting.
                        $url = $raw_url;
                    }
                } elseif ($raw_url !== '' && strpos($raw_url, '/') === 0) {
                    $url = esc_url_raw(home_url($raw_url));
                }
            }

            if ($url !== '' && preg_match('/^(blob:|data:)/i', $url)) {
                $url = '';
            }

            if ($url === '') {
                continue;
            }

            $result[] = [
                'url' => $url,
                'initial_yaw' => isset($item['initial_yaw']) ? (float) $item['initial_yaw'] : 0,
                'initial_pitch' => isset($item['initial_pitch']) ? (float) $item['initial_pitch'] : 0,
                'initial_hfov' => isset($item['initial_hfov']) ? (float) $item['initial_hfov'] : 100,
                'show_controls' => isset($item['show_controls']) && (string) $item['show_controls'] === '0' ? false : true,
                'auto_rotate' => isset($item['auto_rotate']) && (string) $item['auto_rotate'] === '1',
            ];
        }

        return $result;
    }

    private static function render_notice(): void
    {
        $notice = isset($_GET['t360_notice']) ? sanitize_key(wp_unslash($_GET['t360_notice'])) : '';

        if ($notice === '') {
            return;
        }

        $map = [
            'group_saved' => ['success', 'Категорію збережено.'],
            'group_error' => ['error', 'Не вдалося зберегти категорію.'],
            'tour_saved' => ['success', 'Тур збережено.'],
            'tour_error' => ['error', 'Не вдалося зберегти тур.'],
        ];

        if (! isset($map[$notice])) {
            return;
        }

        [$type, $message] = $map[$notice];
        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>' . esc_html($message) . '</p></div>';
    }

    private static function get_group_page_url(int $group_id): string
    {
        return (string) add_query_arg([
            'page' => self::GROUP_PAGE_SLUG,
            'group_id' => $group_id,
        ], admin_url('admin.php'));
    }
}
