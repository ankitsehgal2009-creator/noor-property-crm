<?php
defined('ABSPATH') || exit;

/**
 * Divi modules (Divi 4 API; Divi 5 runs them through its Divi 4 compatibility layer).
 * Each module has the same options as its shortcode and is styled from the Design tab.
 */
class Noor_PC_Divi
{
    public static function init()
    {
        add_action('et_builder_ready', array(__CLASS__, 'register'));
    }

    public static function register()
    {
        if (! class_exists('ET_Builder_Module')) {
            return;
        }
        require_once NOOR_PC_DIR . 'includes/divi/modules.php';
    }
}
