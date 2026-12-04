<?php
defined('ABSPATH') || exit;

/** HTML for listings, the property page, search, enquiry form and areas. Plain markup with noor- classes so Divi styling still applies. */
class Noor_PC_Render
{
    private static $styled = false;

    public static function assets()
    {
        wp_enqueue_style('noor-pc');
        wp_enqueue_script('noor-pc');
        if (self::$styled) {
            return '';
        }
        self::$styled = true;
        $accent = Noor_PC_Settings::get('accent');
        $radius = 14;
        if (Noor_PC_Settings::get('use_crm_colors') && ! $accent) {
            $info = Noor_PC_Api::info();
            if (! is_wp_error($info)) {
                $accent = isset($info['branding']['accent']) ? $info['branding']['accent'] : '';
                $radius = isset($info['branding']['radius']) ? (int) $info['branding']['radius'] : 14;
            }
        }
        $accent = sanitize_hex_color($accent) ?: '#C2560E';
        return '<style id="noor-pc-vars">.noor{--noor-accent:' . esc_attr($accent) . ';--noor-radius:' . max(0, min(32, $radius)) . 'px}</style>';
    }

    /** Indian grouping: 1,05,00,000 */
    public static function inr($n)
    {
        $n = round((float) $n);
        $s = (string) abs($n);
        if (strlen($s) > 3) {
            $last = substr($s, -3);
            $rest = substr($s, 0, -3);
            $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last;
        }
        return ($n < 0 ? '-' : '') . $s;
    }

    public static function error($e)
    {
        if (current_user_can('manage_options')) {
            return '<div class="noor noor-notice">' . esc_html(sprintf(__('NOOR Property: %s', 'noor-property'), $e->get_error_message())) . '</div>';
        }
        return '';
    }

    public static function card(array $p)
    {
        $url = Noor_PC_Settings::property_url($p['slug']);
        $badges = array();
        if (! empty($p['featured'])) {
            $badges[] = '<span class="noor-badge">' . esc_html__('Featured', 'noor-property') . '</span>';
        }
        if ($p['status'] !== 'available') {
            $badges[] = '<span class="noor-badge noor-badge-' . esc_attr($p['status']) . '">' . esc_html($p['status'] === 'sold' ? __('Sold', 'noor-property') : __('On hold', 'noor-property')) . '</span>';
        }
        $facts = array_filter(array($p['area_label'], $p['bedrooms'] ? $p['bedrooms'] . ' BHK' : '', $p['facing'] ? sprintf(__('%s facing', 'noor-property'), $p['facing']) : '', ! empty($p['corner']) ? __('Corner', 'noor-property') : ''));
        ob_start(); ?>
        <article class="noor-card">
            <a class="noor-card-img" href="<?php echo esc_url($url); ?>">
                <?php if ($p['image']) : ?><img src="<?php echo esc_url($p['image']); ?>" alt="<?php echo esc_attr($p['title']); ?>" loading="lazy"><?php endif; ?>
                <span class="noor-badges"><?php echo implode('', $badges); ?><span class="noor-badge noor-badge-type"><?php echo esc_html($p['type_label']); ?></span></span>
            </a>
            <div class="noor-card-body">
                <div class="noor-price"><?php echo esc_html($p['price_label']); ?><?php if ($p['rate_label']) : ?> <small><?php echo esc_html($p['rate_label']); ?></small><?php endif; ?></div>
                <h3 class="noor-card-title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($p['title']); ?></a></h3>
                <div class="noor-loc"><?php echo esc_html(trim($p['sector'] . ', ' . $p['city'], ', ')); ?></div>
                <?php if ($facts) : ?><div class="noor-facts"><?php foreach ($facts as $f) : ?><span><?php echo esc_html($f); ?></span><?php endforeach; ?></div><?php endif; ?>
            </div>
        </article>
        <?php return ob_get_clean();
    }

    public static function grid(array $atts)
    {
        $page = max(1, isset($_GET['noor_page']) ? (int) $_GET['noor_page'] : 1);
        $args = array(
            'type' => $atts['type'], 'purpose' => $atts['purpose'], 'sector' => $atts['sector'], 'featured' => $atts['featured'] ? 1 : null,
            'sort' => $atts['sort'], 'per_page' => (int) $atts['limit'], 'status' => $atts['status'], 'ids' => $atts['ids'],
        );
        if (! empty($atts['use_query'])) {
            foreach (array('type', 'purpose', 'sector', 'q', 'min', 'max', 'bhk', 'sort') as $k) {
                if (isset($_GET['noor_' . $k]) && $_GET['noor_' . $k] !== '') {
                    $args[$k] = sanitize_text_field(wp_unslash($_GET['noor_' . $k]));
                }
            }
        }
        if (! empty($atts['paginate'])) {
            $args['page'] = $page;
        }
        $res = Noor_PC_Api::get('properties', $args);
        if (is_wp_error($res)) {
            return self::error($res);
        }
        $cols = max(1, min(4, (int) $atts['columns']));
        $html = self::assets() . '<div class="noor noor-grid-wrap">';
        if (empty($res['data'])) {
            $html .= '<p class="noor-empty">' . esc_html($atts['empty'] ?: __('No properties match. Please call us — new listings come in every week.', 'noor-property')) . '</p>';
        } else {
            $html .= '<div class="noor-grid noor-cols-' . $cols . ' noor-style-' . esc_attr(Noor_PC_Settings::get('card_style', 'shadow')) . '">';
            foreach ($res['data'] as $p) {
                $html .= self::card($p);
            }
            $html .= '</div>';
            if (! empty($atts['paginate']) && $res['meta']['pages'] > 1) {
                $html .= '<nav class="noor-pages" aria-label="' . esc_attr__('Pages', 'noor-property') . '">';
                for ($i = 1; $i <= $res['meta']['pages']; $i++) {
                    $html .= $i === $res['meta']['page'] ? '<span class="on">' . $i . '</span>' : '<a href="' . esc_url(add_query_arg('noor_page', $i)) . '">' . $i . '</a>';
                }
                $html .= '</nav>';
            }
        }
        return $html . '</div>';
    }

    public static function search(array $atts)
    {
        $info = Noor_PC_Api::info();
        if (is_wp_error($info)) {
            return self::error($info);
        }
        $g = function ($k) { return isset($_GET['noor_' . $k]) ? sanitize_text_field(wp_unslash($_GET['noor_' . $k])) : ''; };
        $action = $atts['action'] ?: Noor_PC_Settings::listing_url();
        $budgets = array('' => __('Any budget', 'noor-property'), '2500000' => __('Up to ₹25 L', 'noor-property'), '5000000' => __('Up to ₹50 L', 'noor-property'),
            '10000000' => __('Up to ₹1 Cr', 'noor-property'), '20000000' => __('Up to ₹2 Cr', 'noor-property'), '50000000' => __('Up to ₹5 Cr', 'noor-property'));
        ob_start(); echo self::assets(); ?>
        <form class="noor noor-search" method="get" action="<?php echo esc_url($action); ?>" role="search">
            <label><span><?php esc_html_e('Looking for', 'noor-property'); ?></span><select name="noor_type"><option value=""><?php esc_html_e('Any type', 'noor-property'); ?></option>
                <?php foreach ($info['types'] as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($g('type'), $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?></select></label>
            <label><span><?php esc_html_e('Area', 'noor-property'); ?></span><select name="noor_sector"><option value=""><?php esc_html_e('Any area', 'noor-property'); ?></option>
                <?php foreach ($info['sectors'] as $s) : ?><option value="<?php echo esc_attr($s['name']); ?>" <?php selected($g('sector'), $s['name']); ?>><?php echo esc_html($s['name'] . ' (' . $s['count'] . ')'); ?></option><?php endforeach; ?></select></label>
            <label><span><?php esc_html_e('Budget', 'noor-property'); ?></span><select name="noor_max"><?php foreach ($budgets as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($g('max'), (string) $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?></select></label>
            <?php if (! empty($atts['bhk'])) : ?><label><span>BHK</span><select name="noor_bhk"><option value=""><?php esc_html_e('Any', 'noor-property'); ?></option><?php foreach (array(1, 2, 3, 4, 5) as $b) : ?><option value="<?php echo $b; ?>" <?php selected($g('bhk'), (string) $b); ?>><?php echo $b; ?>+</option><?php endforeach; ?></select></label><?php endif; ?>
            <label class="noor-search-q"><span><?php esc_html_e('Keyword', 'noor-property'); ?></span><input type="search" name="noor_q" value="<?php echo esc_attr($g('q')); ?>" placeholder="<?php esc_attr_e('Sector, project, ID', 'noor-property'); ?>"></label>
            <button type="submit" class="noor-btn"><?php echo esc_html($atts['button'] ?: __('Search', 'noor-property')); ?></button>
        </form>
        <?php return ob_get_clean();
    }

    public static function property($slug, array $atts = array())
    {
        if (! $slug) {
            return current_user_can('manage_options') ? '<div class="noor noor-notice">' . esc_html__('NOOR Property: this page shows one property. Open it from a listing (e.g. /property/your-listing/).', 'noor-property') . '</div>' : '';
        }
        $res = Noor_PC_Api::get('properties/' . rawurlencode($slug));
        if (is_wp_error($res)) {
            $data = $res->get_error_data();
            if (is_array($data) && isset($data['status']) && (int) $data['status'] === 404) {
                return '<div class="noor"><p class="noor-empty">' . esc_html__('This property is no longer listed.', 'noor-property') . ' <a href="' . esc_url(Noor_PC_Settings::listing_url()) . '">' . esc_html__('See all properties', 'noor-property') . '</a></p></div>';
            }
            return self::error($res);
        }
        $p = $res['data'];
        $info = Noor_PC_Api::info();
        $biz = is_wp_error($info) ? array() : $info['business'];
        $wa = ! empty($biz['whatsapp']) ? 'https://wa.me/91' . substr(preg_replace('/\D/', '', $biz['whatsapp']), -10) . '?text=' . rawurlencode(sprintf(__('Hello, I am interested in %1$s (%2$s).', 'noor-property'), $p['title'], $p['code'])) : '';
        ob_start(); echo self::assets(); ?>
        <div class="noor noor-property">
            <div class="noor-gallery" data-noor-gallery>
                <?php if (! empty($p['images'])) : ?>
                    <img class="noor-gallery-main" src="<?php echo esc_url($p['images'][0]['url']); ?>" alt="<?php echo esc_attr($p['images'][0]['alt']); ?>">
                    <?php if (count($p['images']) > 1) : ?><div class="noor-thumbs"><?php foreach ($p['images'] as $i => $img) : ?><button type="button" data-src="<?php echo esc_url($img['url']); ?>" class="<?php echo $i === 0 ? 'on' : ''; ?>"><img src="<?php echo esc_url($img['thumb']); ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
                <?php else : ?><div class="noor-gallery-empty"><?php esc_html_e('Photos on request', 'noor-property'); ?></div><?php endif; ?>
            </div>
            <div class="noor-property-grid">
                <div class="noor-property-main">
                    <div class="noor-badges noor-badges-inline"><span class="noor-badge noor-badge-type"><?php echo esc_html($p['type_label']); ?></span><span class="noor-badge"><?php echo esc_html($p['purpose'] === 'rent' ? __('For rent', 'noor-property') : __('For sale', 'noor-property')); ?></span><span class="noor-code">ID <?php echo esc_html($p['code']); ?></span></div>
                    <h1 class="noor-title"><?php echo esc_html($p['title']); ?></h1>
                    <div class="noor-loc"><?php echo esc_html(trim($p['sector'] . ', ' . $p['city'], ', ')); ?></div>
                    <div class="noor-price noor-price-lg"><?php echo esc_html($p['price_label']); ?><?php if ($p['rate_label']) : ?> <small><?php echo esc_html($p['rate_label']); ?></small><?php endif; ?></div>
                    <dl class="noor-specs">
                        <?php foreach (array(__('Area', 'noor-property') => $p['area_label'], __('Bedrooms', 'noor-property') => $p['bedrooms'], __('Bathrooms', 'noor-property') => $p['bathrooms'], __('Facing', 'noor-property') => $p['facing'], __('Road', 'noor-property') => $p['road_width'], __('Ownership', 'noor-property') => $p['ownership'], __('Corner', 'noor-property') => ! empty($p['corner']) ? __('Yes', 'noor-property') : '', __('Park facing', 'noor-property') => ! empty($p['park_facing']) ? __('Yes', 'noor-property') : '') as $k => $v) : if (! $v) { continue; } ?>
                            <div><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if (! empty($p['price_breakdown'])) : $b = $p['price_breakdown']; ?>
                        <h2 class="noor-h2"><?php esc_html_e('Price breakdown', 'noor-property'); ?></h2>
                        <table class="noor-breakdown">
                            <tr><td><?php echo esc_html(sprintf(__('Rate ₹%1$s × %2$s %3$s', 'noor-property'), self::inr($b['rate']), $b['area'] + 0, $b['unit'])); ?></td><td>₹<?php echo esc_html(self::inr($b['base'])); ?></td></tr>
                            <?php if ($b['plc'] > 0) : ?><tr><td><?php echo esc_html(sprintf(__('Location charges (PLC) %s%%', 'noor-property'), $b['plc_pct'] + 0)); ?></td><td>₹<?php echo esc_html(self::inr($b['plc'])); ?></td></tr><?php endif; ?>
                            <?php if ($b['extra'] > 0) : ?><tr><td><?php esc_html_e('Other charges', 'noor-property'); ?></td><td>₹<?php echo esc_html(self::inr($b['extra'])); ?></td></tr><?php endif; ?>
                            <tr class="noor-total"><td><?php esc_html_e('Total', 'noor-property'); ?></td><td>₹<?php echo esc_html(self::inr($b['total'])); ?></td></tr>
                        </table>
                        <p class="noor-small"><?php esc_html_e('Stamp duty and registration are extra. Prices can change; please confirm before booking.', 'noor-property'); ?></p>
                    <?php endif; ?>
                    <?php if (! empty($p['description'])) : ?><h2 class="noor-h2"><?php esc_html_e('About this property', 'noor-property'); ?></h2><div class="noor-desc"><?php echo wpautop(esc_html($p['description'])); ?></div><?php endif; ?>
                    <?php if (! empty($p['amenities'])) : ?><h2 class="noor-h2"><?php esc_html_e('Amenities', 'noor-property'); ?></h2><ul class="noor-amenities"><?php foreach ((array) $p['amenities'] as $a) : ?><li><?php echo esc_html($a); ?></li><?php endforeach; ?></ul><?php endif; ?>
                    <?php if (! empty($p['video_url']) && ($embed = wp_oembed_get($p['video_url']))) : ?><div class="noor-video"><?php echo $embed; ?></div><?php endif; ?>
                    <?php if (! empty($p['lat']) && ! empty($p['lng'])) : ?><iframe class="noor-map" title="<?php esc_attr_e('Map', 'noor-property'); ?>" loading="lazy" src="https://maps.google.com/maps?q=<?php echo esc_attr($p['lat'] . ',' . $p['lng']); ?>&z=15&output=embed"></iframe><?php endif; ?>
                </div>
                <aside class="noor-property-side">
                    <div class="noor-box">
                        <h2 class="noor-h2"><?php esc_html_e('Interested? Talk to us', 'noor-property'); ?></h2>
                        <?php if (! empty($biz['phone'])) : ?><a class="noor-btn noor-btn-block" href="tel:<?php echo esc_attr($biz['phone']); ?>"><?php echo esc_html(sprintf(__('Call %s', 'noor-property'), $biz['phone'])); ?></a><?php endif; ?>
                        <?php if ($wa && Noor_PC_Settings::get('show_whatsapp')) : ?><a class="noor-btn noor-btn-wa noor-btn-block" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
                        <?php echo self::enquiry(array('property' => $p['slug'], 'title' => '', 'visit' => 1)); ?>
                    </div>
                </aside>
            </div>
            <?php if (! empty($p['similar'])) : ?>
                <h2 class="noor-h2"><?php esc_html_e('Similar properties', 'noor-property'); ?></h2>
                <div class="noor-grid noor-cols-3 noor-style-<?php echo esc_attr(Noor_PC_Settings::get('card_style', 'shadow')); ?>"><?php foreach ($p['similar'] as $s) { echo self::card($s); } ?></div>
            <?php endif; ?>
        </div>
        <?php return ob_get_clean();
    }

    public static function enquiry(array $atts)
    {
        $id = 'noor-enq-' . wp_rand(1000, 99999);
        $title = isset($atts['title']) ? $atts['title'] : __('Send an enquiry', 'noor-property');
        ob_start(); echo self::assets(); ?>
        <form class="noor noor-enquiry" id="<?php echo esc_attr($id); ?>" data-noor-enquiry novalidate>
            <?php if ($title !== '') : ?><h3 class="noor-h3"><?php echo esc_html($title); ?></h3><?php endif; ?>
            <input type="hidden" name="property" value="<?php echo esc_attr(isset($atts['property']) ? $atts['property'] : ''); ?>">
            <input type="hidden" name="campaign" value="<?php echo esc_attr(isset($atts['campaign']) ? $atts['campaign'] : ''); ?>">
            <label><span><?php esc_html_e('Your name', 'noor-property'); ?></span><input name="name" required autocomplete="name"></label>
            <label><span><?php esc_html_e('Mobile number', 'noor-property'); ?></span><input name="phone" type="tel" required minlength="10" maxlength="15" autocomplete="tel"></label>
            <?php if (! empty($atts['email'])) : ?><label><span><?php esc_html_e('Email', 'noor-property'); ?></span><input name="email" type="email" autocomplete="email"></label><?php endif; ?>
            <label><span><?php esc_html_e('Message', 'noor-property'); ?></span><textarea name="message" rows="3" placeholder="<?php esc_attr_e('Budget, preferred sector, when you want to visit…', 'noor-property'); ?>"></textarea></label>
            <?php if (! empty($atts['visit'])) : ?><label class="noor-check"><input type="checkbox" name="want_visit" value="1"> <?php esc_html_e('I want a site visit', 'noor-property'); ?></label><?php endif; ?>
            <label class="noor-check"><input type="checkbox" name="consent" value="1" checked> <?php echo esc_html(Noor_PC_Settings::get('consent_text')); ?></label>
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="noor-hp" aria-hidden="true">
            <button type="submit" class="noor-btn noor-btn-block"><?php echo esc_html(! empty($atts['button']) ? $atts['button'] : __('Send', 'noor-property')); ?></button>
            <p class="noor-msg" role="status" data-thanks="<?php echo esc_attr(Noor_PC_Settings::get('thank_you') ?: __('Thank you! We will call you shortly.', 'noor-property')); ?>"></p>
        </form>
        <?php return ob_get_clean();
    }

    public static function areas(array $atts)
    {
        $res = Noor_PC_Api::get('areas');
        if (is_wp_error($res)) {
            return self::error($res);
        }
        $html = self::assets() . '<div class="noor noor-areas">';
        foreach (array_slice($res['areas'], 0, (int) $atts['limit']) as $a) {
            $html .= '<a class="noor-area" href="' . esc_url(Noor_PC_Settings::listing_url(array('noor_sector' => $a['name']))) . '"><b>' . esc_html($a['name']) . '</b><span>' . esc_html(sprintf(_n('%d property', '%d properties', $a['count'], 'noor-property'), $a['count'])) . '</span></a>';
        }
        return $html . '</div>';
    }
}
