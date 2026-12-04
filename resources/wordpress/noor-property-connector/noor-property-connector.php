<?php
/**
 * Plugin Name:       NOOR Property Connector
 * Plugin URI:        https://akmedtechsolutions.online/
 * Description:       Shows listings from your NOOR Property CRM on this WordPress site — Divi modules, shortcodes, property pages, search, enquiry form (straight into the CRM), SEO and sitemap.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Er. Ankit Sehgal
 * License:           GPL-2.0-or-later
 * Text Domain:       noor-property
 */

defined('ABSPATH') || exit;

define('NOOR_PC_VERSION', '1.0.0');
define('NOOR_PC_FILE', __FILE__);
define('NOOR_PC_DIR', plugin_dir_path(__FILE__));
define('NOOR_PC_URL', plugin_dir_url(__FILE__));

require_once NOOR_PC_DIR . 'includes/class-settings.php';
require_once NOOR_PC_DIR . 'includes/class-api.php';
require_once NOOR_PC_DIR . 'includes/class-render.php';
require_once NOOR_PC_DIR . 'includes/class-shortcodes.php';
require_once NOOR_PC_DIR . 'includes/class-router.php';
require_once NOOR_PC_DIR . 'includes/class-seo.php';
require_once NOOR_PC_DIR . 'includes/class-rest.php';
require_once NOOR_PC_DIR . 'includes/class-admin.php';
require_once NOOR_PC_DIR . 'includes/class-divi.php';

add_action('plugins_loaded', function () {
    load_plugin_textdomain('noor-property', false, dirname(plugin_basename(NOOR_PC_FILE)) . '/languages');
    Noor_PC_Shortcodes::init();
    Noor_PC_Router::init();
    Noor_PC_Seo::init();
    Noor_PC_Rest::init();
    Noor_PC_Admin::init();
    Noor_PC_Divi::init();
});

add_action('wp_enqueue_scripts', function () {
    wp_register_style('noor-pc', NOOR_PC_URL . 'assets/noor.css', array(), NOOR_PC_VERSION);
    wp_register_script('noor-pc', NOOR_PC_URL . 'assets/noor.js', array(), NOOR_PC_VERSION, true);
    wp_localize_script('noor-pc', 'NoorPC', array(
        'rest'  => esc_url_raw(rest_url('noor/v1/')),
        'nonce' => wp_create_nonce('wp_rest'),
        'i18n'  => array(
            'sending' => __('Sending…', 'noor-property'),
            'error'   => __('Could not send. Please call us instead.', 'noor-property'),
        ),
    ));
});

register_activation_hook(__FILE__, array('Noor_PC_Settings', 'activate'));
register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
