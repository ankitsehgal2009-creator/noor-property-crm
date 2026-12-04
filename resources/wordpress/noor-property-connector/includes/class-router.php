<?php
defined('ABSPATH') || exit;

/** Pretty property links: /property/{slug}/ opens the "Property" page (designed in Divi) with that listing. */
class Noor_PC_Router
{
    private static $cache = array();

    public static function init()
    {
        add_action('init', array(__CLASS__, 'rules'));
        add_filter('query_vars', function ($vars) {
            $vars[] = 'noor_property';
            return $vars;
        });
        add_action('template_redirect', array(__CLASS__, 'not_found'));
    }

    public static function rules()
    {
        $base = trim(Noor_PC_Settings::get('property_base', 'property'), '/');
        $page = (int) Noor_PC_Settings::get('property_page');
        if ($page) {
            add_rewrite_rule('^' . preg_quote($base, '#') . '/([^/]+)/?$', 'index.php?page_id=' . $page . '&noor_property=$matches[1]', 'top');
        }
    }

    public static function current_slug()
    {
        $slug = get_query_var('noor_property');
        if (! $slug && isset($_GET['noor_property'])) {
            $slug = wp_unslash($_GET['noor_property']);
        }
        return $slug ? sanitize_title($slug) : '';
    }

    /** The property being viewed (cached for the request). */
    public static function current_property($slug = '')
    {
        $slug = $slug ?: self::current_slug();
        if (! $slug) {
            return null;
        }
        if (! array_key_exists($slug, self::$cache)) {
            $res = Noor_PC_Api::get('properties/' . rawurlencode($slug));
            self::$cache[$slug] = is_wp_error($res) ? null : $res['data'];
        }
        return self::$cache[$slug];
    }

    /** A removed listing answers 404 so search engines drop it. */
    public static function not_found()
    {
        if (self::current_slug() && Noor_PC_Api::ready() && ! self::current_property()) {
            $res = Noor_PC_Api::get('properties/' . rawurlencode(self::current_slug()));
            $data = is_wp_error($res) ? $res->get_error_data() : null;
            if (is_array($data) && isset($data['status']) && (int) $data['status'] === 404) {
                status_header(404);
                nocache_headers();
            }
        }
    }
}
