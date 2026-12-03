<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Themes, accents and mobile navigation styles. Admin sets the default and which ones brokers can use;
 * users may override if allowed. Output is a set of CSS variables applied on <html>.
 */
class Theme
{
    public const THEMES = [
        'frosted' => ['name' => 'Frosted glass', 'accent' => 'orange', 'mode' => 'light', 'glass' => true,
            'bg' => 'linear-gradient(160deg,#DAD1C6 0%,#BBAE9E 35%,#93867A 62%,#E4DDD3 100%)', 'surface' => 'rgba(255,255,255,.86)',
            'panel' => 'rgba(255,255,255,.30)', 'side' => 'rgba(255,255,255,.32)', 'ink' => '#1E1B18', 'muted' => '#5E5852', 'border' => 'rgba(255,255,255,.8)',
            'input' => 'rgba(255,255,255,.7)', 'aside' => 'rgba(46,40,35,.5)', 'radius' => '20px', 'shadow' => '0 8px 22px rgba(70,55,40,.10)'],
        'frosted_dark' => ['name' => 'Frosted dark', 'accent' => 'orange', 'mode' => 'dark', 'glass' => true,
            'bg' => 'linear-gradient(160deg,#3B342E,#1F1B18 55%,#4A4037)', 'surface' => 'rgba(40,36,32,.78)', 'panel' => 'rgba(30,27,24,.45)',
            'side' => 'rgba(30,27,24,.5)', 'ink' => '#F5F1EC', 'muted' => '#CFC6BC', 'border' => 'rgba(255,255,255,.14)', 'input' => 'rgba(255,255,255,.08)',
            'aside' => 'rgba(10,9,8,.45)', 'radius' => '20px', 'shadow' => '0 8px 22px rgba(0,0,0,.3)'],
        'light' => ['name' => 'Classic light', 'accent' => 'emerald', 'mode' => 'light', 'glass' => false,
            'bg' => '#F6F4EE', 'surface' => '#FFFFFF', 'panel' => 'transparent', 'side' => '#0B3B32', 'side_ink' => '#D8E6E1', 'ink' => '#17201D', 'muted' => '#5E6B66',
            'border' => '#E4E0D5', 'input' => '#FFFFFF', 'aside' => '#0B3B32', 'radius' => '14px', 'shadow' => '0 1px 3px rgba(0,0,0,.05)'],
        'sand' => ['name' => 'Warm sand', 'accent' => 'saffron', 'mode' => 'light', 'glass' => false,
            'bg' => '#F3EBDD', 'surface' => '#FFFBF3', 'panel' => 'transparent', 'side' => '#4A3623', 'side_ink' => '#F4E9D6', 'ink' => '#2B2118', 'muted' => '#6B5B49',
            'border' => '#E2D5BE', 'input' => '#FFFFFF', 'aside' => '#4A3623', 'radius' => '16px', 'shadow' => '0 1px 3px rgba(0,0,0,.05)'],
        'dark' => ['name' => 'Midnight dark', 'accent' => 'emerald', 'mode' => 'dark', 'glass' => false,
            'bg' => '#0F1513', 'surface' => '#18211E', 'panel' => 'transparent', 'side' => '#0A0F0D', 'side_ink' => '#C9D6D1', 'ink' => '#EAF0EE', 'muted' => '#A3B3AD',
            'border' => '#2A3834', 'input' => '#101816', 'aside' => '#0A0F0D', 'radius' => '14px', 'shadow' => 'none'],
        'glass' => ['name' => 'Glass', 'accent' => 'emerald', 'mode' => 'light', 'glass' => true,
            'bg' => 'linear-gradient(135deg,#8CC1B3,#EACB8E 55%,#9DB9DC)', 'surface' => 'rgba(255,255,255,.6)', 'panel' => 'rgba(255,255,255,.25)',
            'side' => 'rgba(255,255,255,.42)', 'ink' => '#12201C', 'muted' => '#2F3F3A', 'border' => 'rgba(255,255,255,.75)', 'input' => 'rgba(255,255,255,.7)',
            'aside' => 'rgba(255,255,255,.35)', 'aside_ink' => '#12201C', 'radius' => '18px', 'shadow' => '0 8px 20px rgba(0,0,0,.08)'],
        'soft' => ['name' => 'Soft blue', 'accent' => 'sky', 'mode' => 'light', 'glass' => false,
            'bg' => '#E3EBF8', 'surface' => '#EAF0FB', 'panel' => 'transparent', 'side' => '#E3EBF8', 'side_ink' => '#1B2A4A', 'ink' => '#1B2A4A', 'muted' => '#4F5F80',
            'border' => 'rgba(255,255,255,.85)', 'input' => '#EAF0FB', 'aside' => '#DDE6F6', 'aside_ink' => '#1B2A4A', 'radius' => '22px',
            'shadow' => '8px 8px 18px rgba(150,168,200,.45),-6px -6px 14px rgba(255,255,255,.9)'],
        'mint' => ['name' => 'Fresh mint', 'accent' => 'mint', 'mode' => 'light', 'glass' => false,
            'bg' => '#E9F7F1', 'surface' => '#FFFFFF', 'panel' => 'transparent', 'side' => '#FFFFFF', 'side_ink' => '#10231C', 'ink' => '#10231C', 'muted' => '#4C6159',
            'border' => '#D5ECE2', 'input' => '#F4FBF8', 'aside' => '#FFFFFF', 'aside_ink' => '#10231C', 'radius' => '16px', 'shadow' => '0 4px 14px rgba(16,120,90,.10)'],
        'royal' => ['name' => 'Royal blue', 'accent' => 'blue', 'mode' => 'light', 'glass' => false,
            'bg' => '#EEF1FC', 'surface' => '#FFFFFF', 'panel' => 'transparent', 'side' => '#FFFFFF', 'side_ink' => '#14213D', 'ink' => '#14213D', 'muted' => '#4D5A7A',
            'border' => '#E1E6F7', 'input' => '#F6F8FE', 'aside' => '#FFFFFF', 'aside_ink' => '#14213D', 'radius' => '14px', 'shadow' => '0 2px 10px rgba(36,86,201,.08)'],
        'medical' => ['name' => 'Medical green', 'accent' => 'green', 'mode' => 'light', 'glass' => false,
            'bg' => '#ECEFEE', 'surface' => '#FFFFFF', 'panel' => 'transparent', 'side' => '#007A45', 'side_ink' => '#FFFFFF', 'ink' => '#1A2A24', 'muted' => '#52625C',
            'border' => '#E0E5E3', 'input' => '#FFFFFF', 'aside' => '#007A45', 'radius' => '8px', 'shadow' => '0 1px 4px rgba(0,0,0,.08)'],
        'medical_dark' => ['name' => 'Medical dark', 'accent' => 'green', 'mode' => 'dark', 'glass' => false,
            'bg' => '#26323A', 'surface' => '#34444D', 'panel' => 'transparent', 'side' => '#2D3B43', 'side_ink' => '#D5E0E4', 'ink' => '#EAF0F2', 'muted' => '#B0BEC4',
            'border' => '#43555F', 'input' => '#2B3840', 'aside' => '#2D3B43', 'radius' => '10px', 'shadow' => '0 2px 8px rgba(0,0,0,.25)'],
        'violet' => ['name' => 'Violet depth', 'accent' => 'violet', 'mode' => 'light', 'glass' => false,
            'bg' => '#ECEBFA', 'surface' => '#F6F5FE', 'panel' => 'transparent', 'side' => '#F1F0FC', 'side_ink' => '#1F1B3A', 'ink' => '#1F1B3A', 'muted' => '#58537A',
            'border' => 'rgba(255,255,255,.9)', 'input' => '#F6F5FE', 'aside' => '#E6E3FA', 'aside_ink' => '#1F1B3A', 'radius' => '20px', 'shadow' => '0 12px 24px rgba(109,40,217,.14)'],
    ];

    /** Accent colours: c = button colour (white text passes 4.5:1), soft = tinted background, ink = text on soft. */
    public const ACCENTS = [
        'orange' => ['name' => 'Orange', 'c' => '#C2560E', 'bright' => '#E8792B', 'soft' => '#FCE6D6', 'ink' => '#8A3805'],
        'emerald' => ['name' => 'Emerald', 'c' => '#0F5C4D', 'bright' => '#14806B', 'soft' => '#E1EFEA', 'ink' => '#0B4237'],
        'mint' => ['name' => 'Mint', 'c' => '#0B7A5B', 'bright' => '#10B981', 'soft' => '#D8F2E7', 'ink' => '#065F46'],
        'sky' => ['name' => 'Sky blue', 'c' => '#2F66D9', 'bright' => '#4F86F7', 'soft' => '#DCE7FC', 'ink' => '#1E3FA0'],
        'blue' => ['name' => 'Royal blue', 'c' => '#2456C9', 'bright' => '#3B6FE0', 'soft' => '#E0E8FD', 'ink' => '#1E3FA0'],
        'violet' => ['name' => 'Violet', 'c' => '#6D28D9', 'bright' => '#8B5CF6', 'soft' => '#EDE5FD', 'ink' => '#4C1D95'],
        'green' => ['name' => 'Medical green', 'c' => '#007A45', 'bright' => '#00A35C', 'soft' => '#DDF3E8', 'ink' => '#00573A'],
        'saffron' => ['name' => 'Saffron', 'c' => '#B8620B', 'bright' => '#E07B12', 'soft' => '#FDEBD3', 'ink' => '#7A3E05'],
        'plum' => ['name' => 'Plum', 'c' => '#7B2D82', 'bright' => '#9D3FA6', 'soft' => '#F5E3F7', 'ink' => '#4C1D6B'],
        'ocean' => ['name' => 'Ocean', 'c' => '#0E7490', 'bright' => '#0891B2', 'soft' => '#D9F2F8', 'ink' => '#0B4F63'],
    ];

    public const NAV_STYLES = [
        'minimal' => 'Minimal clean', 'glass' => 'Glassmorphism', 'floating' => 'Floating detached', 'neumorph' => 'Neumorphism',
        'pill' => 'Pill highlight', 'fab' => 'Center action', 'gradient' => 'Gradient bold', 'outline' => 'Outline icons',
        'indicator' => 'Tab with indicator', 'curved' => 'Curved background', 'dock' => 'Dock style',
    ];

    public static function enabledThemes(): array
    {
        $off = (array) Setting::get('themes_disabled', []);
        return array_diff_key(static::THEMES, array_flip($off));
    }

    public static function current(): array
    {
        $user = auth()->user();
        $allowUser = (bool) Setting::get('theme_user_choice', true);
        $enabled = static::enabledThemes();

        $themeKey = Setting::get('theme_default', 'frosted');
        if ($allowUser && $user?->theme && isset($enabled[$user->theme])) {
            $themeKey = $user->theme;
        }
        if (! isset(static::THEMES[$themeKey])) {
            $themeKey = 'frosted';
        }
        $theme = static::THEMES[$themeKey];

        $accentKey = Setting::get('accent_default') ?: $theme['accent'];
        if ($allowUser && Setting::get('accent_user_choice', true) && $user?->accent) {
            $accentKey = $user->accent;
        }
        $accent = static::ACCENTS[$accentKey] ?? static::ACCENTS['orange'];

        $nav = Setting::get('nav_style_default', 'dock');
        if ($allowUser && $user?->nav_style && isset(static::NAV_STYLES[$user->nav_style])) {
            $nav = $user->nav_style;
        }

        return ['key' => $themeKey, 'theme' => $theme, 'accent_key' => $accentKey, 'accent' => $accent, 'nav' => $nav,
            'follow_system' => (bool) Setting::get('theme_follow_system', true)];
    }

    public static function cssVars(?array $cur = null): string
    {
        $cur ??= static::current();
        $t = $cur['theme'];
        $a = $cur['accent'];
        $vars = [
            '--bg' => $t['bg'], '--surface' => $t['surface'], '--panel' => $t['panel'], '--side' => $t['side'],
            '--side-ink' => $t['side_ink'] ?? $t['ink'], '--ink' => $t['ink'], '--muted' => $t['muted'], '--border' => $t['border'],
            '--input' => $t['input'], '--aside' => $t['aside'], '--aside-ink' => $t['aside_ink'] ?? '#FFFFFF',
            '--radius' => $t['radius'], '--shadow' => $t['shadow'],
            '--accent' => $a['c'], '--accent-bright' => $a['bright'], '--accent-soft' => $a['soft'], '--accent-ink' => $a['ink'],
            '--blur' => ! empty($t['glass']) ? 'blur(24px) saturate(1.15)' : 'none',
        ];
        $css = '';
        foreach ($vars as $k => $v) {
            $css .= $k.':'.$v.';';
        }
        return $css;
    }
}
