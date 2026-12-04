<?php
defined('ABSPATH') || exit;

/** Talks to the CRM's /api/v1/site endpoints, with a short cache so pages stay fast. */
class Noor_PC_Api
{
    public static function ready()
    {
        return Noor_PC_Settings::get('crm_url') && Noor_PC_Settings::get('api_key');
    }

    private static function cache_key($path, $args)
    {
        return 'noor_pc_' . md5((int) get_option('noor_pc_cache_ver', 1) . '|' . $path . '|' . wp_json_encode($args) . '|' . Noor_PC_Settings::lang());
    }

    /** @return array|WP_Error */
    public static function get($path, array $args = array(), $cache = true)
    {
        if (! self::ready()) {
            return new WP_Error('noor_not_connected', __('Connect the CRM in NOOR Property → Connection.', 'noor-property'));
        }
        $key = self::cache_key($path, $args);
        if ($cache && ($hit = get_transient($key)) !== false) {
            return $hit;
        }
        $args['lang'] = Noor_PC_Settings::lang();
        $url = untrailingslashit(Noor_PC_Settings::get('crm_url')) . '/api/v1/site/' . ltrim($path, '/');
        $res = wp_remote_get(add_query_arg(array_filter($args, function ($v) { return $v !== null && $v !== ''; }), $url), array(
            'timeout' => 12,
            'headers' => array('Authorization' => 'Bearer ' . Noor_PC_Settings::get('api_key'), 'Accept' => 'application/json'),
        ));
        $out = self::decode($res);
        if (! is_wp_error($out) && $cache) {
            set_transient($key, $out, max(1, (int) Noor_PC_Settings::get('cache_minutes', 10)) * MINUTE_IN_SECONDS);
            // Keep a long-lived copy to show if the CRM is unreachable for a while.
            set_transient($key . '_stale', $out, DAY_IN_SECONDS);
        } elseif (is_wp_error($out) && $cache && ($stale = get_transient($key . '_stale')) !== false) {
            return $stale;
        }
        return $out;
    }

    /** @return array|WP_Error */
    public static function post($path, array $body)
    {
        if (! self::ready()) {
            return new WP_Error('noor_not_connected', __('The website is not connected to the CRM yet.', 'noor-property'));
        }
        $res = wp_remote_post(untrailingslashit(Noor_PC_Settings::get('crm_url')) . '/api/v1/site/' . ltrim($path, '/'), array(
            'timeout' => 15,
            'headers' => array('Authorization' => 'Bearer ' . Noor_PC_Settings::get('api_key'), 'Accept' => 'application/json', 'Content-Type' => 'application/json'),
            'body'    => wp_json_encode($body),
        ));
        return self::decode($res);
    }

    private static function decode($res)
    {
        if (is_wp_error($res)) {
            return $res;
        }
        $code = wp_remote_retrieve_response_code($res);
        $data = json_decode(wp_remote_retrieve_body($res), true);
        if ($code >= 400 || ! is_array($data)) {
            $msg = is_array($data) && ! empty($data['message']) ? $data['message'] : sprintf(__('The CRM answered with error %d.', 'noor-property'), $code);
            if (is_array($data) && ! empty($data['errors'])) {
                $first = reset($data['errors']);
                $msg = is_array($first) ? reset($first) : $msg;
            }
            return new WP_Error('noor_api', $msg, array('status' => $code));
        }
        return $data;
    }

    public static function info()
    {
        $info = self::get('info', array('site_url' => home_url('/')));
        if (! is_wp_error($info) && ! empty($info['purge_secret']) && $info['purge_secret'] !== Noor_PC_Settings::get('purge_secret')) {
            Noor_PC_Settings::update(array('purge_secret' => $info['purge_secret']));
        }
        return $info;
    }

    public static function flush()
    {
        update_option('noor_pc_cache_ver', (int) get_option('noor_pc_cache_ver', 1) + 1, false);
    }
}
