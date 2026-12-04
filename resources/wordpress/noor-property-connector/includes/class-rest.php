<?php
defined('ABSPATH') || exit;

/** /wp-json/noor/v1/enquiry (visitor form → CRM lead; the key never reaches the browser) and /purge (CRM tells us a listing changed). */
class Noor_PC_Rest
{
    public static function init()
    {
        add_action('rest_api_init', function () {
            register_rest_route('noor/v1', '/enquiry', array('methods' => 'POST', 'callback' => array(__CLASS__, 'enquiry'), 'permission_callback' => '__return_true'));
            register_rest_route('noor/v1', '/purge', array('methods' => 'POST', 'callback' => array(__CLASS__, 'purge'), 'permission_callback' => '__return_true'));
        });
    }

    public static function enquiry(WP_REST_Request $req)
    {
        $p = $req->get_json_params() ?: $req->get_body_params();
        if (! empty($p['website'])) {
            return new WP_REST_Response(array('ok' => true), 200); // bot
        }
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $rate = 'noor_pc_rl_' . md5($ip);
        $n = (int) get_transient($rate);
        if ($n >= 6) {
            return new WP_REST_Response(array('ok' => false, 'message' => __('Too many tries. Please call us.', 'noor-property')), 429);
        }
        set_transient($rate, $n + 1, 10 * MINUTE_IN_SECONDS);
        $phone = preg_replace('/[^\d+]/', '', isset($p['phone']) ? (string) $p['phone'] : '');
        $name = sanitize_text_field(isset($p['name']) ? $p['name'] : '');
        if ($name === '' || strlen(preg_replace('/\D/', '', $phone)) < 10) {
            return new WP_REST_Response(array('ok' => false, 'message' => __('Please enter your name and a 10-digit mobile number.', 'noor-property')), 422);
        }
        $res = Noor_PC_Api::post('enquiries', array(
            'name' => $name, 'phone' => $phone, 'email' => sanitize_email(isset($p['email']) ? $p['email'] : '') ?: null,
            'message' => sanitize_textarea_field(isset($p['message']) ? $p['message'] : ''), 'property' => sanitize_title(isset($p['property']) ? $p['property'] : ''),
            'consent' => ! empty($p['consent']), 'want_visit' => ! empty($p['want_visit']), 'campaign' => sanitize_text_field(isset($p['campaign']) ? $p['campaign'] : ''),
            'page_url' => esc_url_raw(wp_get_referer() ?: home_url('/')),
        ));
        if (is_wp_error($res)) {
            return new WP_REST_Response(array('ok' => false, 'message' => $res->get_error_message()), 502);
        }
        do_action('noor_pc_enquiry_sent', $p, $res);
        return new WP_REST_Response(array('ok' => true, 'message' => Noor_PC_Settings::get('thank_you') ?: $res['message']), 200);
    }

    public static function purge(WP_REST_Request $req)
    {
        $secret = (string) Noor_PC_Settings::get('purge_secret');
        $body = $req->get_body();
        $sig = (string) $req->get_header('x-noor-signature');
        $data = json_decode($body, true);
        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $body, $secret), $sig) || ! is_array($data) || abs(time() - (int) $data['ts']) > 300) {
            return new WP_REST_Response(array('ok' => false), 401);
        }
        Noor_PC_Api::flush();
        do_action('noor_pc_purged', isset($data['slugs']) ? (array) $data['slugs'] : array());
        // Clear page caches of common plugins so new prices show at once.
        if (function_exists('rocket_clean_domain')) { rocket_clean_domain(); }
        if (function_exists('w3tc_flush_all')) { w3tc_flush_all(); }
        if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); }
        if (class_exists('LiteSpeed_Cache_API') && method_exists('LiteSpeed_Cache_API', 'purge_all')) { LiteSpeed_Cache_API::purge_all(); }
        do_action('litespeed_purge_all');
        if (class_exists('ET_Core_PageResource') && method_exists('ET_Core_PageResource', 'remove_static_resources')) { ET_Core_PageResource::remove_static_resources('all', 'all'); }
        return new WP_REST_Response(array('ok' => true), 200);
    }
}
