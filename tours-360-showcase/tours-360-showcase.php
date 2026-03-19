<?php

/**
 * Plugin Name: 3D Tour Showcase
 * Description: Group 360 tours and show them in a modal viewer without heavy simultaneous rendering.
 * Version: 0.1.0
 * Author: Oleksandr Samuskov
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (! defined('ABSPATH')) {
    exit;
}

define('T360_PLUGIN_FILE', __FILE__);
define('T360_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('T360_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once T360_PLUGIN_DIR . 'includes/class-t360-groups.php';
require_once T360_PLUGIN_DIR . 'includes/class-t360-tours.php';
require_once T360_PLUGIN_DIR . 'includes/class-t360-shortcodes.php';
require_once T360_PLUGIN_DIR . 'includes/class-t360-admin.php';

add_action('plugins_loaded', static function () {
    T360_Groups::init();
    T360_Tours::init();
    T360_Shortcodes::init();
    T360_Admin::init();
});
