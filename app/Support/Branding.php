<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Look and text of the CRM, login page and built-in website: logo, names, fonts, text size, corner radius,
 * custom accent colour, custom CSS and wording overrides (English and Hindi). Platform values are the defaults;
 * each broker can set their own.
 */
class Branding
{
    /** Google Fonts that read well for business apps. Keys are CSS family names. */
    public const FONTS = [
        'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@400;500;600;700;800', 'Inter' => 'Inter:wght@400;500;600;700;800', 'Poppins' => 'Poppins:wght@400;500;600;700;800',
        'Montserrat' => 'Montserrat:wght@400;500;600;700;800', 'Roboto' => 'Roboto:wght@400;500;700;900', 'Open Sans' => 'Open+Sans:wght@400;500;600;700;800',
        'Lato' => 'Lato:wght@400;700;900', 'Nunito' => 'Nunito:wght@400;500;600;700;800', 'DM Sans' => 'DM+Sans:wght@400;500;600;700;800',
        'Manrope' => 'Manrope:wght@400;500;600;700;800', 'Outfit' => 'Outfit:wght@400;500;600;700;800', 'Mulish' => 'Mulish:wght@400;500;600;700;800',
        'Raleway' => 'Raleway:wght@400;500;600;700;800', 'Work Sans' => 'Work+Sans:wght@400;500;600;700;800', 'Urbanist' => 'Urbanist:wght@400;500;600;700;800',
        'Sora' => 'Sora:wght@400;500;600;700;800', 'Rubik' => 'Rubik:wght@400;500;600;700;800', 'Playfair Display' => 'Playfair+Display:wght@500;600;700;800',
        'Merriweather' => 'Merriweather:wght@400;700;900', 'Lora' => 'Lora:wght@400;500;600;700', 'Cormorant Garamond' => 'Cormorant+Garamond:wght@500;600;700',
        'Rajdhani' => 'Rajdhani:wght@500;600;700', 'Noto Sans' => 'Noto+Sans:wght@400;500;600;700;800', 'System' => '',
    ];

    public const HINDI_FONTS = [
        'Noto Sans Devanagari' => 'Noto+Sans+Devanagari:wght@400;500;600;700', 'Hind' => 'Hind:wght@400;500;600;700', 'Mukta' => 'Mukta:wght@400;500;600;700;800',
        'Poppins' => 'Poppins:wght@400;500;600;700', 'Baloo 2' => 'Baloo+2:wght@400;500;600;700;800', 'Tiro Devanagari Hindi' => 'Tiro+Devanagari+Hindi',
        'Yatra One' => 'Yatra+One', 'Karma' => 'Karma:wght@400;500;600;700', 'Rozha One' => 'Rozha+One',
    ];

    /** key => [label, default] */
    public const FIELDS = [
        'brand_app_name' => 'App name (shown in the menu and browser tab)', 'brand_short_name' => 'Short name (phone app icon)', 'brand_tagline' => 'Tagline under the name',
        'brand_font_body' => 'Body font', 'brand_font_head' => 'Heading font', 'brand_font_hindi' => 'Hindi font', 'brand_font_size' => 'Text size',
        'brand_head_scale' => 'Heading size', 'brand_radius' => 'Corner roundness', 'brand_accent_custom' => 'Custom accent colour', 'brand_weight' => 'Text weight',
        'brand_login_title' => 'Login page title', 'brand_login_text' => 'Login page message', 'brand_footer_text' => 'Footer text', 'brand_support_phone' => 'Support phone shown to staff',
        'brand_support_email' => 'Support email shown to staff', 'brand_custom_css' => 'Custom CSS',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }

    public static function appName(): string
    {
        return (string) (Setting::get('brand_app_name') ?: Setting::get('business_name') ?: Setting::platform('platform_name', 'NOOR Property'));
    }

    public static function shortName(): string
    {
        return (string) (Setting::get('brand_short_name') ?: Setting::get('business_short') ?: mb_substr(static::appName(), 0, 12));
    }

    public static function logo(): ?string
    {
        $l = Setting::get('logo');
        return $l ? asset('storage/'.$l) : null;
    }

    public static function favicon(): string
    {
        $f = Setting::get('favicon') ?: Setting::get('logo');
        return $f ? asset('storage/'.$f) : asset('favicon.ico');
    }

    public static function loginBackground(): ?string
    {
        $b = Setting::get('brand_login_bg');
        return $b ? asset('storage/'.$b) : null;
    }

    /** The developer credit. Set by the super admin; white-label plans may hide it if the super admin allows. */
    public static function credit(): ?string
    {
        $text = (string) Setting::platform('platform_credit_text', 'Designed & Developed By Er. Ankit Sehgal');
        $tenant = Tenancy::current();
        if ($tenant && $tenant->whiteLabel() && Setting::platform('platform_white_label_hides_credit', false) && Setting::get('brand_hide_credit')) {
            return null;
        }
        return $text === '' ? null : $text;
    }

    public static function footer(): ?string
    {
        return Setting::get('brand_footer_text') ?: null;
    }

    /** Fonts link + CSS variables for <head>. */
    public static function head(bool $site = false): string
    {
        $body = static::font('brand_font_body', 'Plus Jakarta Sans', static::FONTS);
        $head = static::font('brand_font_head', $body, static::FONTS);
        $hindi = static::font('brand_font_hindi', 'Noto Sans Devanagari', static::HINDI_FONTS);
        $families = [];
        foreach ([[$body, static::FONTS], [$head, static::FONTS], [$hindi, static::HINDI_FONTS]] as [$f, $list]) {
            if (! empty($list[$f])) {
                $families[$list[$f]] = true;
            }
        }
        $html = '';
        if ($families) {
            $html .= '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
            $html .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family='.implode('&family=', array_keys($families)).'&display=swap">';
        }
        $stack = fn ($f) => $f === 'System' ? 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif' : '"'.$f.'",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif';
        $size = max(12, min(20, (int) (Setting::get('brand_font_size') ?: 15)));
        $scale = max(0.8, min(1.5, (float) (Setting::get('brand_head_scale') ?: 1)));
        $weight = in_array((string) Setting::get('brand_weight'), ['300', '400', '500'], true) ? Setting::get('brand_weight') : '400';
        $vars = ['--font-body' => $stack($body).',"'.$hindi.'"', '--font-head' => $stack($head).',"'.$hindi.'"', '--font-hindi' => '"'.$hindi.'",'.$stack($body),
            '--fs' => $size.'px', '--head-scale' => (string) $scale, '--body-weight' => $weight];
        $radius = Setting::get('brand_radius');
        if (is_numeric($radius)) {
            $vars['--radius'] = max(0, min(32, (int) $radius)).'px';
        }
        $accent = (string) Setting::get('brand_accent_custom');
        if (preg_match('/^#[0-9a-f]{6}$/i', $accent)) {
            $vars['--accent'] = $accent;
            $vars['--accent-bright'] = $accent;
            $vars['--accent-soft'] = $accent.'26';
        }
        $css = ':root{';
        foreach ($vars as $k => $v) {
            $css .= $k.':'.$v.';';
        }
        $css .= '}';
        $custom = (string) Setting::get('brand_custom_css');
        if ($custom !== '') {
            $css .= str_ireplace(['</style', '<script'], '', $custom);
        }
        return $html.'<style id="brand">'.$css.'</style>';
    }

    private static function font(string $key, string $default, array $list): string
    {
        $v = (string) Setting::get($key);
        return array_key_exists($v, $list) ? $v : $default;
    }

    /** Applies the broker's wording overrides on top of the language files. */
    public static function applyTextOverrides(string $locale): void
    {
        $over = (array) Setting::get('brand_text_'.$locale, []);
        if (! $over) {
            return;
        }
        $t = app('translator');
        $t->load('*', '*', $locale);
        $lines = [];
        foreach ($over as $from => $to) {
            if (is_string($from) && is_string($to) && trim($to) !== '') {
                $lines['*.'.$from] = $to;
            }
        }
        $t->addLines($lines, $locale);
    }
}
