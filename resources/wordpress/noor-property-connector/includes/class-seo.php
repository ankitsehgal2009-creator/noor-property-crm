<?php
defined('ABSPATH') || exit;

/** Title, description, canonical, Open Graph and schema.org data for property pages; properties in the WordPress sitemap. Works alongside Yoast and Rank Math. */
class Noor_PC_Seo
{
    public static function init()
    {
        if (! Noor_PC_Settings::get('seo', 1)) {
            return;
        }
        add_filter('pre_get_document_title', array(__CLASS__, 'title'), 99);
        add_filter('wpseo_title', array(__CLASS__, 'title'), 99);
        add_filter('rank_math/frontend/title', array(__CLASS__, 'title'), 99);
        add_filter('wpseo_metadesc', array(__CLASS__, 'desc'), 99);
        add_filter('rank_math/frontend/description', array(__CLASS__, 'desc'), 99);
        add_filter('wpseo_canonical', array(__CLASS__, 'canonical'), 99);
        add_filter('rank_math/frontend/canonical', array(__CLASS__, 'canonical'), 99);
        add_filter('get_canonical_url', array(__CLASS__, 'canonical'), 99);
        add_filter('wpseo_opengraph_image', array(__CLASS__, 'image'), 99);
        add_action('wp_head', array(__CLASS__, 'head'), 2);
        if (Noor_PC_Settings::get('sitemap', 1)) {
            add_action('init', function () {
                if (function_exists('wp_register_sitemap_provider') && class_exists('WP_Sitemaps_Provider')) {
                    require_once NOOR_PC_DIR . 'includes/class-sitemap.php';
                    wp_register_sitemap_provider('noorproperties', new Noor_PC_Sitemap());
                }
            });
        }
    }

    private static function p()
    {
        return Noor_PC_Router::current_slug() ? Noor_PC_Router::current_property() : null;
    }

    private static function seo_plugin()
    {
        return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION');
    }

    public static function title($title)
    {
        $p = self::p();
        return $p && ! empty($p['seo']['title']) ? $p['seo']['title'] : $title;
    }

    public static function desc($desc)
    {
        $p = self::p();
        return $p && ! empty($p['seo']['description']) ? $p['seo']['description'] : $desc;
    }

    public static function canonical($url)
    {
        $p = self::p();
        return $p ? Noor_PC_Settings::property_url($p['slug']) : $url;
    }

    public static function image($img)
    {
        $p = self::p();
        return $p && ! empty($p['image']) ? $p['image'] : $img;
    }

    public static function head()
    {
        $p = self::p();
        if (! $p) {
            return;
        }
        $url = Noor_PC_Settings::property_url($p['slug']);
        if (! self::seo_plugin()) {
            echo '<meta name="description" content="' . esc_attr($p['seo']['description']) . "\">\n";
            echo '<meta property="og:title" content="' . esc_attr($p['seo']['title']) . "\">\n";
            echo '<meta property="og:description" content="' . esc_attr($p['seo']['description']) . "\">\n";
            echo '<meta property="og:url" content="' . esc_url($url) . "\">\n<meta property=\"og:type\" content=\"product\">\n";
            if (! empty($p['image'])) {
                echo '<meta property="og:image" content="' . esc_url($p['image']) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
            }
        }
        $info = Noor_PC_Api::info();
        $biz = is_wp_error($info) ? array() : $info['business'];
        $schema = array(
            '@context' => 'https://schema.org', '@type' => 'RealEstateListing', 'name' => $p['title'], 'url' => $url,
            'description' => $p['seo']['description'], 'datePosted' => isset($p['updated_at']) ? substr($p['updated_at'], 0, 10) : null,
            'image' => wp_list_pluck((array) $p['images'], 'url'),
            'about' => array_filter(array('@type' => in_array($p['type'], array('plot', 'land'), true) ? 'Place' : 'Accommodation',
                'address' => array('@type' => 'PostalAddress', 'addressLocality' => trim($p['sector'] . ', ' . $p['city'], ', '), 'addressRegion' => 'Punjab', 'addressCountry' => 'IN'),
                'floorSize' => $p['area'] ? array('@type' => 'QuantitativeValue', 'value' => $p['area'], 'unitText' => $p['area_unit']) : null,
                'numberOfRooms' => $p['bedrooms'] ?: null)),
            'offers' => $p['price'] ? array('@type' => 'Offer', 'price' => $p['price'], 'priceCurrency' => 'INR',
                'availability' => $p['status'] === 'available' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'seller' => array('@type' => 'RealEstateAgent', 'name' => isset($biz['name']) ? $biz['name'] : get_bloginfo('name'), 'telephone' => isset($biz['phone']) ? $biz['phone'] : null)) : null,
        );
        echo '<script type="application/ld+json">' . wp_json_encode(array_filter($schema), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}
