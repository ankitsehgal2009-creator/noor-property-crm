<?php
defined('ABSPATH') || exit;

class Noor_PC_Shortcodes
{
    public static function init()
    {
        add_shortcode('noor_properties', array(__CLASS__, 'properties'));
        add_shortcode('noor_search', array(__CLASS__, 'search'));
        add_shortcode('noor_property', array(__CLASS__, 'property'));
        add_shortcode('noor_enquiry', array(__CLASS__, 'enquiry'));
        add_shortcode('noor_areas', array(__CLASS__, 'areas'));
        add_shortcode('noor_field', array(__CLASS__, 'field'));
        add_shortcode('noor_business', array(__CLASS__, 'business'));
    }

    public static function properties($atts)
    {
        $atts = shortcode_atts(array('type' => '', 'purpose' => '', 'sector' => '', 'featured' => '', 'limit' => Noor_PC_Settings::get('per_page', 12),
            'columns' => Noor_PC_Settings::get('columns', 3), 'sort' => '', 'status' => '', 'ids' => '', 'paginate' => '', 'use_query' => '1', 'empty' => ''), $atts, 'noor_properties');
        $atts['featured'] = filter_var($atts['featured'], FILTER_VALIDATE_BOOLEAN);
        $atts['paginate'] = filter_var($atts['paginate'], FILTER_VALIDATE_BOOLEAN);
        $atts['use_query'] = filter_var($atts['use_query'], FILTER_VALIDATE_BOOLEAN);
        return Noor_PC_Render::grid($atts);
    }

    public static function search($atts)
    {
        return Noor_PC_Render::search(shortcode_atts(array('action' => '', 'button' => '', 'bhk' => '1'), $atts, 'noor_search'));
    }

    public static function property($atts)
    {
        $atts = shortcode_atts(array('slug' => ''), $atts, 'noor_property');
        return Noor_PC_Render::property($atts['slug'] ?: Noor_PC_Router::current_slug());
    }

    public static function enquiry($atts)
    {
        $atts = shortcode_atts(array('title' => __('Send an enquiry', 'noor-property'), 'button' => '', 'property' => '', 'email' => '', 'visit' => '', 'campaign' => ''), $atts, 'noor_enquiry');
        if (! $atts['property'] && Noor_PC_Router::current_slug()) {
            $atts['property'] = Noor_PC_Router::current_slug();
        }
        return Noor_PC_Render::enquiry($atts);
    }

    public static function areas($atts)
    {
        return Noor_PC_Render::areas(shortcode_atts(array('limit' => 24), $atts, 'noor_areas'));
    }

    /** One value of the property being viewed, for custom Divi layouts: [noor_field name="price_label"] */
    public static function field($atts)
    {
        $atts = shortcode_atts(array('name' => 'title', 'slug' => '', 'before' => '', 'after' => ''), $atts, 'noor_field');
        $p = Noor_PC_Router::current_property($atts['slug']);
        if (! $p) {
            return '';
        }
        $map = array('price' => 'price_label', 'rate' => 'rate_label', 'area' => 'area_label', 'type' => 'type_label');
        $key = isset($map[$atts['name']]) ? $map[$atts['name']] : $atts['name'];
        if ($key === 'image' && ! empty($p['images'][0]['url'])) {
            return '<img src="' . esc_url($p['images'][0]['url']) . '" alt="' . esc_attr($p['title']) . '">';
        }
        if ($key === 'gallery') {
            Noor_PC_Render::assets();
            $out = '<div class="noor noor-gallery-grid">';
            foreach ((array) $p['images'] as $img) {
                $out .= '<img src="' . esc_url($img['url']) . '" alt="' . esc_attr($img['alt']) . '" loading="lazy">';
            }
            return $out . '</div>';
        }
        if ($key === 'description') {
            return wpautop(esc_html((string) $p['description']));
        }
        if ($key === 'url') {
            return esc_url(Noor_PC_Settings::property_url($p['slug']));
        }
        $v = isset($p[$key]) ? $p[$key] : '';
        if (is_bool($v)) {
            $v = $v ? __('Yes', 'noor-property') : '';
        }
        return is_scalar($v) && $v !== '' ? esc_html($atts['before'] . $v . $atts['after']) : '';
    }

    /** [noor_business name="phone|whatsapp|email|address|city|rera|name|tagline"] */
    public static function business($atts)
    {
        $atts = shortcode_atts(array('name' => 'phone', 'link' => '1'), $atts, 'noor_business');
        $info = Noor_PC_Api::info();
        if (is_wp_error($info) || ! isset($info['business'][$atts['name']])) {
            return '';
        }
        $v = $info['business'][$atts['name']];
        if (! is_scalar($v) || $v === '') {
            return '';
        }
        if ($atts['link'] === '1' && $atts['name'] === 'phone') {
            return '<a href="tel:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
        }
        if ($atts['link'] === '1' && $atts['name'] === 'whatsapp') {
            return '<a href="https://wa.me/91' . esc_attr(substr(preg_replace('/\D/', '', $v), -10)) . '" target="_blank" rel="noopener">' . esc_html($v) . '</a>';
        }
        if ($atts['link'] === '1' && $atts['name'] === 'email') {
            return '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
        }
        return esc_html($v);
    }
}
