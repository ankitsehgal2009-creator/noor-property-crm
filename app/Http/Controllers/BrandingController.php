<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\Branding;
use App\Support\Tenancy;
use App\Support\Theme;
use Illuminate\Http\Request;

/**
 * Branding & look: names, logo, favicon, login page, fonts, text size, colours, corners, wording and custom CSS.
 * A broker owner edits their own; the super admin with no broker open edits the platform defaults.
 */
class BrandingController extends Controller
{
    private function canCss(): bool
    {
        $u = auth()->user();
        return $u->isSuperAdmin() || (bool) Tenancy::current()?->whiteLabel();
    }

    public function index()
    {
        $platform = Tenancy::current() === null;
        return view('branding.index', ['title' => $platform ? __('Platform branding') : __('Branding & look'),
            'subtitle' => $platform ? __('Defaults for every broker who has not set their own') : __('Logo, names, fonts, text size, colours and wording'),
            'active' => $platform ? 'platform_branding' : 'branding', 'platform' => $platform, 'canCss' => $this->canCss(),
            'canHideCredit' => ! $platform && Tenancy::current()->whiteLabel() && Setting::platform('platform_white_label_hides_credit', false),
            'themes' => Theme::THEMES, 'accents' => Theme::ACCENTS, 'navs' => Theme::NAV_STYLES]);
    }

    public function save(Request $request)
    {
        $fonts = implode(',', array_map(fn ($f) => str_replace(',', '', $f), array_keys(Branding::FONTS)));
        $data = $request->validate([
            'brand_app_name' => 'nullable|string|max:60', 'brand_short_name' => 'nullable|string|max:20', 'brand_tagline' => 'nullable|string|max:60',
            'brand_login_title' => 'nullable|string|max:80', 'brand_login_text' => 'nullable|string|max:200', 'brand_footer_text' => 'nullable|string|max:160',
            'brand_support_phone' => 'nullable|string|max:20', 'brand_support_email' => 'nullable|email',
            'brand_font_body' => 'nullable|in:'.$fonts, 'brand_font_head' => 'nullable|in:'.$fonts, 'brand_font_hindi' => 'nullable|in:'.implode(',', array_keys(Branding::HINDI_FONTS)),
            'brand_font_size' => 'required|integer|min:12|max:20', 'brand_head_scale' => 'required|numeric|min:0.8|max:1.5', 'brand_weight' => 'nullable|in:300,400,500',
            'brand_radius' => 'nullable|integer|min:0|max:32', 'brand_accent_custom' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_default' => 'nullable|in:'.implode(',', array_keys(Theme::THEMES)), 'accent_default' => 'nullable|in:'.implode(',', array_keys(Theme::ACCENTS)),
            'nav_style_default' => 'nullable|in:'.implode(',', array_keys(Theme::NAV_STYLES)),
            'text_en' => 'nullable|string|max:20000', 'text_hi' => 'nullable|string|max:20000', 'brand_custom_css' => 'nullable|string|max:20000',
            'logo' => 'nullable|image|max:2048', 'favicon' => 'nullable|image|max:512', 'brand_login_bg' => 'nullable|image|max:4096',
        ]);
        foreach (['brand_app_name', 'brand_short_name', 'brand_tagline', 'brand_login_title', 'brand_login_text', 'brand_footer_text', 'brand_support_phone', 'brand_support_email',
            'brand_font_body', 'brand_font_head', 'brand_font_hindi', 'brand_font_size', 'brand_head_scale', 'brand_weight', 'brand_radius', 'brand_accent_custom'] as $k) {
            Setting::put($k, $data[$k] ?? null);
        }
        foreach (['theme_default', 'accent_default', 'nav_style_default'] as $k) {
            if ($request->filled($k)) {
                Setting::put($k, $data[$k]);
            }
        }
        Setting::put('brand_text_en', $this->parseTexts($data['text_en'] ?? ''));
        Setting::put('brand_text_hi', $this->parseTexts($data['text_hi'] ?? ''));
        if ($this->canCss()) {
            Setting::put('brand_custom_css', $data['brand_custom_css'] ?? null);
        }
        if (Tenancy::current()?->whiteLabel()) {
            Setting::put('brand_hide_credit', $request->boolean('brand_hide_credit'));
        }
        foreach (['logo', 'favicon', 'brand_login_bg'] as $img) {
            if ($request->hasFile($img)) {
                Setting::put($img, $request->file($img)->store('branding/'.(Tenancy::id() ?? 'platform'), 'public'));
            } elseif ($request->boolean('remove_'.$img)) {
                Setting::put($img, null);
            }
        }
        AuditLog::record('branding.saved');
        return back()->with('ok', __('Branding saved.'));
    }

    public function reset()
    {
        foreach (array_merge(array_keys(Branding::FIELDS), ['brand_text_en', 'brand_text_hi', 'brand_hide_credit']) as $k) {
            Setting::put($k, null);
        }
        AuditLog::record('branding.reset');
        return back()->with('ok', __('Branding set back to the defaults.'));
    }

    /** "Original text = New text" lines → array. */
    private function parseTexts(string $raw): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            if (! str_contains($line, '=')) {
                continue;
            }
            [$from, $to] = array_map('trim', explode('=', $line, 2));
            if ($from !== '' && $to !== '') {
                $out[mb_substr($from, 0, 200)] = mb_substr($to, 0, 300);
            }
        }
        return array_slice($out, 0, 500, true);
    }
}
