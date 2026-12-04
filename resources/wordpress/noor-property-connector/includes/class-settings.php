<?php
defined('ABSPATH') || exit;

/** Plugin options, with the preset written by the CRM download (preset.php) as the first values. */
class Noor_PC_Settings
{
    const OPTION = 'noor_pc_settings';

    public static function defaults()
    {
        return array(
            'crm_url'        => '',
            'api_key'        => '',
            'cache_minutes'  => 10,
            'property_base'  => 'property',
            'listing_page'   => 0,
            'property_page'  => 0,
            'per_page'       => 12,
            'columns'        => 3,
            'use_crm_colors' => 1,
            'accent'         => '',
            'card_style'     => 'shadow',
            'show_whatsapp'  => 1,
            'seo'            => 1,
            'sitemap'        => 1,
            'consent_text'   => __('I agree to be contacted on call and WhatsApp about properties.', 'noor-property'),
            'thank_you'      => '',
            'purge_secret'   => '',
            'language'       => 'auto',
        );
    }

    public static function all()
    {
        $saved = get_option(self::OPTION, array());
        return wp_parse_args(is_array($saved) ? $saved : array(), self::defaults());
    }

    public static function get($key, $default = null)
    {
        $all = self::all();
        return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function update(array $values)
    {
        update_option(self::OPTION, array_merge(self::all(), $values));
    }

    public static function activate()
    {
        $preset = NOOR_PC_DIR . 'preset.php';
        if (file_exists($preset) && ! self::get('api_key')) {
            $p = include $preset;
            if (is_array($p)) {
                self::update(array_filter(array('crm_url' => isset($p['crm_url']) ? $p['crm_url'] : '', 'api_key' => isset($p['api_key']) ? $p['api_key'] : '')));
            }
        }
        // Pages the site needs; the broker can redesign them in Divi.
        $pages = array(
            'listing_page'  => array(__('Properties', 'noor-property'), "[noor_search]\n\n[noor_properties limit=\"12\" paginate=\"1\"]"),
            'property_page' => array(__('Property', 'noor-property'), '[noor_property]'),
        );
        foreach ($pages as $key => $p) {
            $id = (int) self::get($key);
            if (! $id || ! get_post($id)) {
                $id = wp_insert_post(array('post_title' => $p[0], 'post_content' => $p[1], 'post_status' => 'publish', 'post_type' => 'page'));
                self::update(array($key => (int) $id));
            }
        }
        Noor_PC_Router::rules();
        flush_rewrite_rules();
    }

    /** Language for listings: WordPress / Polylang / WPML language, or the forced choice. */
    public static function lang()
    {
        $forced = self::get('language', 'auto');
        if ($forced === 'en' || $forced === 'hi') {
            return $forced;
        }
        $loc = function_exists('pll_current_language') ? pll_current_language('slug') : (defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : get_locale());
        return strpos((string) $loc, 'hi') === 0 ? 'hi' : 'en';
    }

    public static function property_url($slug)
    {
        $base = trim(self::get('property_base', 'property'), '/');
        if (get_option('permalink_structure')) {
            return home_url('/' . $base . '/' . rawurlencode($slug) . '/');
        }
        return add_query_arg(array('page_id' => (int) self::get('property_page'), 'noor_property' => $slug), home_url('/'));
    }

    public static function listing_url(array $args = array())
    {
        $id = (int) self::get('listing_page');
        $url = $id ? get_permalink($id) : home_url('/');
        return $args ? add_query_arg($args, $url) : $url;
    }
}
