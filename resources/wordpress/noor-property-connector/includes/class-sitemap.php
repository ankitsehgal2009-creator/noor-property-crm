<?php
defined('ABSPATH') || exit;

/** Adds every listed property to /wp-sitemap.xml. */
class Noor_PC_Sitemap extends WP_Sitemaps_Provider
{
    public function __construct()
    {
        $this->name = 'noorproperties';
        $this->object_type = 'noorproperty';
    }

    public function get_url_list($page_num, $object_subtype = '')
    {
        $res = Noor_PC_Api::get('properties', array('per_page' => 48, 'page' => $page_num, 'status' => 'all', 'sort' => 'newest'));
        if (is_wp_error($res)) {
            return array();
        }
        $out = array();
        foreach ($res['data'] as $p) {
            $out[] = array('loc' => Noor_PC_Settings::property_url($p['slug']), 'lastmod' => $p['updated_at']);
        }
        return $out;
    }

    public function get_max_num_pages($object_subtype = '')
    {
        $res = Noor_PC_Api::get('properties', array('per_page' => 48, 'status' => 'all'));
        return is_wp_error($res) ? 0 : (int) $res['meta']['pages'];
    }
}
