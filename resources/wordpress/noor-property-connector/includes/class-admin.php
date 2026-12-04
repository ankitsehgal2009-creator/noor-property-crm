<?php
defined('ABSPATH') || exit;

/** WordPress admin: NOOR Property → Connection, Display, SEO, Help. */
class Noor_PC_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_post_noor_pc_save', array(__CLASS__, 'save'));
        add_action('admin_post_noor_pc_test', array(__CLASS__, 'test'));
        add_action('admin_post_noor_pc_flush', array(__CLASS__, 'flush'));
        add_filter('plugin_action_links_' . plugin_basename(NOOR_PC_FILE), function ($links) {
            array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=noor-property')) . '">' . esc_html__('Settings', 'noor-property') . '</a>');
            return $links;
        });
        add_action('admin_notices', function () {
            if (! Noor_PC_Api::ready() && current_user_can('manage_options') && (! isset($_GET['page']) || $_GET['page'] !== 'noor-property')) {
                echo '<div class="notice notice-warning"><p>' . wp_kses_post(sprintf(__('NOOR Property Connector: <a href="%s">connect your CRM</a> to show listings.', 'noor-property'), esc_url(admin_url('admin.php?page=noor-property')))) . '</p></div>';
            }
        });
    }

    public static function menu()
    {
        add_menu_page(__('NOOR Property', 'noor-property'), __('NOOR Property', 'noor-property'), 'manage_options', 'noor-property', array(__CLASS__, 'page'), 'dashicons-building', 58);
    }

    public static function page()
    {
        $s = Noor_PC_Settings::all();
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'connection';
        $tabs = array('connection' => __('Connection', 'noor-property'), 'display' => __('Display', 'noor-property'), 'seo' => __('SEO & pages', 'noor-property'), 'help' => __('Shortcodes & Divi', 'noor-property'));
        $pages = get_pages(array('post_status' => 'publish,draft'));
        $info = Noor_PC_Api::ready() ? Noor_PC_Api::info() : null;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('NOOR Property Connector', 'noor-property'); ?></h1>
            <?php if (isset($_GET['noor_msg'])) : ?><div class="notice notice-<?php echo isset($_GET['noor_ok']) && $_GET['noor_ok'] === '0' ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html(wp_unslash($_GET['noor_msg'])); ?></p></div><?php endif; ?>
            <nav class="nav-tab-wrapper"><?php foreach ($tabs as $k => $v) : ?><a href="<?php echo esc_url(admin_url('admin.php?page=noor-property&tab=' . $k)); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($v); ?></a><?php endforeach; ?></nav>
            <?php if ($tab === 'help') : self::help(); return; endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('noor_pc_save'); ?><input type="hidden" name="action" value="noor_pc_save"><input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">
                <table class="form-table" role="presentation">
                <?php if ($tab === 'connection') : ?>
                    <tr><th><label for="crm_url"><?php esc_html_e('CRM address', 'noor-property'); ?></label></th><td><input type="url" class="regular-text" id="crm_url" name="crm_url" value="<?php echo esc_attr($s['crm_url']); ?>" placeholder="https://crm.yourbusiness.in"></td></tr>
                    <tr><th><label for="api_key"><?php esc_html_e('Website key', 'noor-property'); ?></label></th><td><input type="password" class="regular-text" id="api_key" name="api_key" value="<?php echo $s['api_key'] ? '••••••••' . esc_attr(substr($s['api_key'], -4)) : ''; ?>" autocomplete="off" placeholder="nsk_…">
                        <p class="description"><?php esc_html_e('In the CRM: Website (WordPress) → Create key. Leave as it is to keep the saved key.', 'noor-property'); ?></p></td></tr>
                    <tr><th><label for="cache_minutes"><?php esc_html_e('Keep listings for', 'noor-property'); ?></label></th><td><input type="number" min="1" max="1440" id="cache_minutes" name="cache_minutes" value="<?php echo esc_attr($s['cache_minutes']); ?>" class="small-text"> <?php esc_html_e('minutes (the CRM also refreshes this site when a listing changes)', 'noor-property'); ?></td></tr>
                    <tr><th><?php esc_html_e('Language of listings', 'noor-property'); ?></th><td><select name="language"><?php foreach (array('auto' => __('Follow site language (Polylang / WPML)', 'noor-property'), 'en' => 'English', 'hi' => 'हिन्दी') as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($s['language'], $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?></select></td></tr>
                    <tr><th><?php esc_html_e('Status', 'noor-property'); ?></th><td>
                        <?php if (! Noor_PC_Api::ready()) : ?><span style="color:#b45309">● <?php esc_html_e('Not connected', 'noor-property'); ?></span>
                        <?php elseif (is_wp_error($info)) : ?><span style="color:#b91c1c">● <?php echo esc_html($info->get_error_message()); ?></span>
                        <?php else : ?><span style="color:#15803d">● <?php echo esc_html(sprintf(__('Connected to %1$s — %2$d listings on the website', 'noor-property'), $info['business']['name'], $info['counts']['public'])); ?></span><?php endif; ?>
                    </td></tr>
                <?php elseif ($tab === 'display') : ?>
                    <tr><th><?php esc_html_e('Colours', 'noor-property'); ?></th><td><label><input type="checkbox" name="use_crm_colors" value="1" <?php checked($s['use_crm_colors']); ?>> <?php esc_html_e('Use the accent colour set in the CRM branding', 'noor-property'); ?></label><br>
                        <input type="text" name="accent" value="<?php echo esc_attr($s['accent']); ?>" placeholder="#C2560E" class="small-text" style="width:100px"> <?php esc_html_e('or your own colour (overrides the CRM)', 'noor-property'); ?></td></tr>
                    <tr><th><?php esc_html_e('Card style', 'noor-property'); ?></th><td><select name="card_style"><?php foreach (array('shadow' => __('Soft shadow', 'noor-property'), 'border' => __('Thin border', 'noor-property'), 'flat' => __('Flat', 'noor-property'), 'overlay' => __('Text over photo', 'noor-property')) as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($s['card_style'], $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?></select></td></tr>
                    <tr><th><?php esc_html_e('Listings per page', 'noor-property'); ?></th><td><input type="number" min="1" max="48" name="per_page" value="<?php echo esc_attr($s['per_page']); ?>" class="small-text"> · <?php esc_html_e('columns', 'noor-property'); ?> <input type="number" min="1" max="4" name="columns" value="<?php echo esc_attr($s['columns']); ?>" class="small-text"></td></tr>
                    <tr><th><?php esc_html_e('WhatsApp button', 'noor-property'); ?></th><td><label><input type="checkbox" name="show_whatsapp" value="1" <?php checked($s['show_whatsapp']); ?>> <?php esc_html_e('Show on property pages', 'noor-property'); ?></label></td></tr>
                    <tr><th><?php esc_html_e('Consent line', 'noor-property'); ?></th><td><input type="text" class="large-text" name="consent_text" value="<?php echo esc_attr($s['consent_text']); ?>"></td></tr>
                    <tr><th><?php esc_html_e('Thank-you message', 'noor-property'); ?></th><td><input type="text" class="large-text" name="thank_you" value="<?php echo esc_attr($s['thank_you']); ?>" placeholder="<?php esc_attr_e('Thank you! We will call you shortly.', 'noor-property'); ?>"></td></tr>
                <?php elseif ($tab === 'seo') : ?>
                    <tr><th><?php esc_html_e('Property link', 'noor-property'); ?></th><td><code><?php echo esc_html(home_url('/')); ?></code><input type="text" name="property_base" value="<?php echo esc_attr($s['property_base']); ?>" class="small-text" style="width:120px"><code>/your-listing/</code></td></tr>
                    <tr><th><?php esc_html_e('Property page', 'noor-property'); ?></th><td><select name="property_page"><?php foreach ($pages as $pg) : ?><option value="<?php echo (int) $pg->ID; ?>" <?php selected((int) $s['property_page'], $pg->ID); ?>><?php echo esc_html($pg->post_title); ?></option><?php endforeach; ?></select>
                        <p class="description"><?php esc_html_e('Design it in Divi. Put the “NOOR Property details” module on it, or build your own layout with [noor_field] shortcodes.', 'noor-property'); ?></p></td></tr>
                    <tr><th><?php esc_html_e('Listings page', 'noor-property'); ?></th><td><select name="listing_page"><?php foreach ($pages as $pg) : ?><option value="<?php echo (int) $pg->ID; ?>" <?php selected((int) $s['listing_page'], $pg->ID); ?>><?php echo esc_html($pg->post_title); ?></option><?php endforeach; ?></select>
                        <p class="description"><?php esc_html_e('Where the search form sends visitors.', 'noor-property'); ?></p></td></tr>
                    <tr><th>SEO</th><td><label><input type="checkbox" name="seo" value="1" <?php checked($s['seo']); ?>> <?php esc_html_e('Titles, descriptions, Open Graph and schema.org data on property pages (works with Yoast and Rank Math)', 'noor-property'); ?></label></td></tr>
                    <tr><th><?php esc_html_e('Sitemap', 'noor-property'); ?></th><td><label><input type="checkbox" name="sitemap" value="1" <?php checked($s['sitemap']); ?>> <?php echo wp_kses_post(sprintf(__('Add properties to <a href="%s" target="_blank">wp-sitemap.xml</a>', 'noor-property'), esc_url(home_url('/wp-sitemap.xml')))); ?></label></td></tr>
                <?php endif; ?>
                </table>
                <?php submit_button(); ?>
            </form>
            <?php if ($tab === 'connection') : ?>
                <p>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=noor_pc_test'), 'noor_pc_test')); ?>"><?php esc_html_e('Test connection', 'noor-property'); ?></a>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=noor_pc_flush'), 'noor_pc_flush')); ?>"><?php esc_html_e('Refresh listings now', 'noor-property'); ?></a>
                </p>
            <?php endif; ?>
            <p style="color:#666;font-size:12px">NOOR Property Connector v<?php echo esc_html(NOOR_PC_VERSION); ?> · Designed &amp; Developed By Er. Ankit Sehgal</p>
        </div>
        <?php
    }

    private static function help()
    {
        $rows = array(
            '[noor_properties]' => __('Grid of listings. type="plot,flat" purpose="sale|rent" sector="Sector 115" featured="1" limit="9" columns="3" sort="newest|price_asc|price_desc|area_desc" paginate="1" ids="NP0012,NP0015" status="available|sold|all"', 'noor-property'),
            '[noor_search]' => __('Search form. action="https://…/properties/" button="Find" bhk="1"', 'noor-property'),
            '[noor_property]' => __('Full property page for the listing in the address (/property/slug/). slug="…" to show one fixed listing.', 'noor-property'),
            '[noor_enquiry]' => __('Enquiry form → CRM lead. title="…" button="…" email="1" visit="1" campaign="Diwali offer" property="slug"', 'noor-property'),
            '[noor_areas]' => __('Areas / sectors with counts, linking to the listings page. limit="12"', 'noor-property'),
            '[noor_field name="…"]' => __('One value of the current property: title, price, rate, area, type, sector, city, bedrooms, bathrooms, facing, code, description, image, gallery, url', 'noor-property'),
            '[noor_business name="…"]' => __('phone, whatsapp, email, address, city, rera, name, tagline', 'noor-property'),
        );
        echo '<h2>' . esc_html__('Shortcodes', 'noor-property') . '</h2><table class="widefat striped"><tbody>';
        foreach ($rows as $k => $v) {
            echo '<tr><td style="width:220px"><code>' . esc_html($k) . '</code></td><td>' . esc_html($v) . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<h2>Divi</h2><p>' . esc_html__('In the Divi builder, add a module and search “NOOR”: Properties grid, Property search, Property details, Enquiry form, Areas. Each has the same options as the shortcodes, and you can style them in the Design tab. Theme Builder headers and footers stay on property pages. To design the property page yourself, open the “Property” page in Divi and use [noor_field] in Text modules.', 'noor-property') . '</p>';
        echo '<h2>' . esc_html__('Other builders', 'noor-property') . '</h2><p>' . esc_html__('Elementor, Gutenberg, WPBakery: use a Shortcode block / widget with any shortcode above.', 'noor-property') . '</p>';
    }

    public static function save()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('noor_pc_save')) {
            wp_die('403');
        }
        $tab = isset($_POST['tab']) ? sanitize_key($_POST['tab']) : 'connection';
        $in = wp_unslash($_POST);
        $v = array();
        if ($tab === 'connection') {
            $v['crm_url'] = untrailingslashit(esc_url_raw(trim($in['crm_url'])));
            $key = trim((string) $in['api_key']);
            if ($key !== '' && strpos($key, '••••') !== 0) {
                $v['api_key'] = sanitize_text_field($key);
            }
            $v['cache_minutes'] = max(1, min(1440, (int) $in['cache_minutes']));
            $v['language'] = in_array($in['language'], array('auto', 'en', 'hi'), true) ? $in['language'] : 'auto';
        } elseif ($tab === 'display') {
            $v['use_crm_colors'] = empty($in['use_crm_colors']) ? 0 : 1;
            $v['accent'] = sanitize_hex_color($in['accent']) ?: '';
            $v['card_style'] = in_array($in['card_style'], array('shadow', 'border', 'flat', 'overlay'), true) ? $in['card_style'] : 'shadow';
            $v['per_page'] = max(1, min(48, (int) $in['per_page']));
            $v['columns'] = max(1, min(4, (int) $in['columns']));
            $v['show_whatsapp'] = empty($in['show_whatsapp']) ? 0 : 1;
            $v['consent_text'] = sanitize_text_field($in['consent_text']);
            $v['thank_you'] = sanitize_text_field($in['thank_you']);
        } elseif ($tab === 'seo') {
            $v['property_base'] = sanitize_title($in['property_base']) ?: 'property';
            $v['property_page'] = (int) $in['property_page'];
            $v['listing_page'] = (int) $in['listing_page'];
            $v['seo'] = empty($in['seo']) ? 0 : 1;
            $v['sitemap'] = empty($in['sitemap']) ? 0 : 1;
        }
        Noor_PC_Settings::update($v);
        Noor_PC_Api::flush();
        Noor_PC_Router::rules();
        flush_rewrite_rules();
        $msg = __('Saved.', 'noor-property');
        $ok = '1';
        if ($tab === 'connection' && Noor_PC_Api::ready()) {
            $info = Noor_PC_Api::get('info', array('site_url' => home_url('/')), false);
            if (is_wp_error($info)) {
                $msg = sprintf(__('Saved, but the CRM did not accept the connection: %s', 'noor-property'), $info->get_error_message());
                $ok = '0';
            } else {
                Noor_PC_Settings::update(array('purge_secret' => $info['purge_secret']));
                $msg = sprintf(__('Connected to %s.', 'noor-property'), $info['business']['name']);
            }
        }
        wp_safe_redirect(add_query_arg(array('page' => 'noor-property', 'tab' => $tab, 'noor_msg' => rawurlencode($msg), 'noor_ok' => $ok), admin_url('admin.php')));
        exit;
    }

    public static function test()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('noor_pc_test')) {
            wp_die('403');
        }
        $info = Noor_PC_Api::get('info', array('site_url' => home_url('/')), false);
        if (! is_wp_error($info)) {
            Noor_PC_Settings::update(array('purge_secret' => $info['purge_secret']));
        }
        $msg = is_wp_error($info) ? $info->get_error_message() : sprintf(__('Connected to %1$s. %2$d listings are on the website.', 'noor-property'), $info['business']['name'], $info['counts']['public']);
        wp_safe_redirect(add_query_arg(array('page' => 'noor-property', 'noor_msg' => rawurlencode($msg), 'noor_ok' => is_wp_error($info) ? '0' : '1'), admin_url('admin.php')));
        exit;
    }

    public static function flush()
    {
        if (! current_user_can('manage_options') || ! check_admin_referer('noor_pc_flush')) {
            wp_die('403');
        }
        Noor_PC_Api::flush();
        wp_safe_redirect(add_query_arg(array('page' => 'noor-property', 'noor_msg' => rawurlencode(__('Listings refreshed.', 'noor-property'))), admin_url('admin.php')));
        exit;
    }
}
