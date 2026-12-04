<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RateRule;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Services\WhatsAppService;
use App\Support\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Broker owner's settings. Developer-level settings live in AdminController. */
class SettingsController extends Controller
{
    public const TABS = ['business' => 'Business', 'website' => 'Public website', 'watermark' => 'Watermark', 'users' => 'Staff & logins', 'templates' => 'Message templates', 'rates' => 'Circle rates & stamp duty', 'units' => 'Area units', 'notifications' => 'Reminders & digest', 'security' => 'Privacy & security'];

    public function index(string $tab = 'business')
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        return view('settings.index', ['tab' => $tab, 'tabs' => self::TABS, 'title' => __('Settings'), 'subtitle' => __(self::TABS[$tab]), 'active' => 'settings',
            'users' => $tab === 'users' ? User::where('role', '!=', 'super_admin')->orderBy('role')->orderBy('name')->get() : collect(),
            'templates' => $tab === 'templates' ? WhatsappTemplate::orderBy('name')->get() : collect(),
            'rates' => $tab === 'rates' ? RateRule::orderBy('kind')->orderBy('area_name')->get() : collect(),
            'units' => Area::units()]);
    }

    public function save(Request $request, string $tab)
    {
        $fields = match ($tab) {
            'business' => ['business_name' => 'required|string|max:100', 'business_short' => 'nullable|string|max:20', 'business_phone' => 'nullable|string|max:20', 'business_whatsapp' => 'nullable|string|max:20',
                'business_email' => 'nullable|email', 'business_address' => 'nullable|string|max:255', 'business_city' => 'nullable|string|max:80', 'business_lat' => 'nullable|numeric', 'business_lng' => 'nullable|numeric',
                'rera_number' => 'nullable|string|max:60', 'default_commission_pct' => 'nullable|numeric|min:0|max:100', 'default_locale' => 'required|in:en,hi', 'brand_color' => 'nullable|string|max:9'],
            'website' => ['site_tagline' => 'nullable|string|max:120', 'site_tagline_hi' => 'nullable|string|max:120', 'site_about' => 'nullable|string|max:3000', 'site_about_hi' => 'nullable|string|max:3000',
                'site_show_prices' => 'nullable|boolean', 'site_instagram' => 'nullable|url', 'site_facebook' => 'nullable|url', 'site_youtube' => 'nullable|url', 'google_analytics_id' => 'nullable|string|max:30', 'gsc_verification' => 'nullable|string|max:100',
                'share_link_days' => 'nullable|integer|min:1|max:365', 'seo_auto' => 'nullable|boolean', 'seo_require_approval' => 'nullable|boolean'],
            'watermark' => ['watermark_enabled' => 'nullable|boolean', 'watermark_text' => 'nullable|string|max:60', 'watermark_position' => 'required|in:bottom_right,bottom_left,top_right,top_left,center,tiled',
                'watermark_opacity' => 'required|integer|min:5|max:100', 'watermark_size' => 'required|integer|min:8|max:60'],
            'notifications' => ['payment_reminder_days' => 'nullable|integer|min:0|max:30', 'digest_email' => 'nullable|boolean', 'digest_whatsapp' => 'nullable|boolean', 'digest_time' => 'nullable|date_format:H:i',
                'digest_template' => 'nullable|string|max:60', 'posts_need_approval' => 'nullable|boolean'],
            'security' => ['staff_see_owner_phone' => 'nullable|boolean', 'staff_can_export' => 'nullable|boolean', 'wa_require_opt_in' => 'nullable|boolean'],
            'units' => ['area_units' => 'nullable|array', 'area_units.*' => 'nullable|numeric|min:0.0001'],
            default => abort(404),
        };
        $data = $request->validate($fields + ['logo' => 'nullable|image|max:2048', 'watermark_logo' => 'nullable|image|max:2048', 'remove_watermark_logo' => 'nullable|boolean']);
        foreach ($fields as $k => $rule) {
            if (str_contains($k, '.')) {
                continue;
            }
            $value = str_contains($rule, 'boolean') ? $request->boolean($k) : ($data[$k] ?? null);
            Setting::put($k, $value);
        }
        if ($request->hasFile('logo')) {
            Setting::put('logo', $request->file('logo')->store('branding', 'public'));
        }
        if ($request->hasFile('watermark_logo')) {
            Setting::put('watermark_logo', $request->file('watermark_logo')->store('branding', 'public'));
        } elseif ($request->boolean('remove_watermark_logo')) {
            Setting::put('watermark_logo', null);
        }
        AuditLog::record('settings.'.$tab);
        return back()->with('ok', __('Settings saved.'));
    }

    public function saveUser(Request $request)
    {
        $id = $request->input('id');
        $user = $id ? User::where('role', '!=', 'super_admin')->findOrFail($id) : new User();
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)], 'phone' => 'nullable|string|max:20',
            'role' => 'required|in:owner,staff,telecaller,partner', 'commission_pct' => 'nullable|numeric|min:0|max:100', 'active' => 'nullable|boolean', 'password' => 'nullable|min:8']);
        $data['active'] = $request->boolean('active', true);
        if ($data['active'] && (! $user->exists || ! $user->active)) {
            \App\Support\Limits::guard('max_users');
        }
        $newPassword = null;
        if (! $user->exists && empty($data['password'])) {
            $newPassword = Str::password(10, symbols: false);
            $data['password'] = $newPassword;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->fill($data)->save();
        AuditLog::record($id ? 'user.updated' : 'user.created', $user, ['role' => $user->role]);
        return back()->with('ok', $newPassword ? __('Login created: :e / :p (share privately).', ['e' => $user->email, 'p' => $newPassword]) : __('Saved.'));
    }

    public function saveTemplate(Request $request)
    {
        $data = $request->validate(['id' => 'nullable|exists:whatsapp_templates,id', 'name' => 'required|string|max:60|regex:/^[a-z0-9_]+$/', 'language' => 'required|in:en,hi',
            'category' => 'required|in:marketing,utility,authentication', 'body' => 'required|string|max:1024', 'submit' => 'nullable|boolean']);
        $tpl = WhatsappTemplate::updateOrCreate(['id' => $data['id'] ?? null], collect($data)->except(['id', 'submit'])->all());
        if ($request->boolean('submit')) {
            app(WhatsAppService::class)->submitTemplate($tpl);
        }
        return back()->with('ok', __('Template saved.'));
    }

    public function deleteTemplate(WhatsappTemplate $template)
    {
        $template->delete();
        return back()->with('ok', __('Deleted.'));
    }

    public function saveRate(Request $request)
    {
        $data = $request->validate(['id' => 'nullable|exists:rate_rules,id', 'kind' => 'required|in:circle,stamp,registration', 'area_name' => 'required|string|max:80',
            'property_type' => 'nullable|string|max:30', 'buyer_category' => 'nullable|in:male,female,joint,any', 'value' => 'required|numeric|min:0', 'unit' => 'nullable|string|max:10',
            'fixed_fee' => 'nullable|numeric|min:0', 'effective_from' => 'nullable|date', 'note' => 'nullable|string|max:255']);
        $data['fixed_fee'] = $data['fixed_fee'] ?? 0;
        RateRule::updateOrCreate(['id' => $data['id'] ?? null], collect($data)->except('id')->all());
        return back()->with('ok', __('Rate saved.'));
    }

    public function deleteRate(RateRule $rate)
    {
        $rate->delete();
        return back()->with('ok', __('Deleted.'));
    }
}
