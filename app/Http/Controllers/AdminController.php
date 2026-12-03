<?php

namespace App\Http\Controllers;

use App\Models\AiUsageLog;
use App\Models\AppUpdate;
use App\Models\AuditLog;
use App\Models\McpToken;
use App\Models\Setting;
use App\Models\User;
use App\Services\AiService;
use App\Services\MetaAdsService;
use App\Services\UpdateService;
use App\Services\WhatsAppService;
use App\Support\Feature;
use App\Support\Theme;
use App\Support\Version;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Super Admin portal (developer): integrations, features, themes, AI limits, MCP, updates, audit. */
class AdminController extends Controller
{
    public const TABS = ['overview' => 'Overview', 'integrations' => 'Integrations', 'ai' => 'AI usage & limits', 'themes' => 'Themes', 'features' => 'Features', 'mcp' => 'MCP connections', 'updates' => 'Updates & backups', 'audit' => 'Audit log'];

    public function index(Request $request, string $tab = 'overview')
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        $data = ['tab' => $tab, 'tabs' => self::TABS, 'title' => __('Admin portal'), 'subtitle' => __(self::TABS[$tab]), 'active' => 'admin'];
        if (in_array($tab, ['overview', 'ai'], true)) {
            $from = $request->query('period') === '7d' ? now()->subDays(7) : now()->startOfMonth();
            $logs = AiUsageLog::where('created_at', '>=', $from)->when($request->provider, fn ($q, $p) => $q->where('provider', $p));
            $data += [
                'usage' => app(AiService::class)->usageThisMonth(), 'limit' => (int) Setting::get('ai_monthly_token_limit', 2000000),
                'byFeature' => (clone $logs)->selectRaw('feature, provider, count(*) calls, sum(input_tokens + output_tokens) tokens, sum(cost_inr) cost')->groupBy('feature', 'provider')->orderByDesc('tokens')->get(),
                'byUser' => (clone $logs)->with('user')->selectRaw('user_id, count(*) calls, sum(input_tokens + output_tokens) tokens, sum(cost_inr) cost')->groupBy('user_id')->orderByDesc('tokens')->get(),
                'recent' => (clone $logs)->with('user')->latest()->limit(25)->get(),
            ];
        }
        if ($tab === 'overview') {
            $data += ['health' => $this->health()];
        }
        if ($tab === 'mcp') {
            $data += ['tokens' => McpToken::with('user')->latest()->get(), 'users' => User::whereIn('role', ['super_admin', 'owner', 'staff'])->get()];
        }
        if ($tab === 'updates') {
            $data += ['updates' => AppUpdate::latest()->limit(10)->get(), 'version' => Version::current(), 'check' => session('update_check')];
        }
        if ($tab === 'audit') {
            $data += ['logs' => AuditLog::with('user')->latest()->paginate(50)];
        }
        return view('admin.index', $data);
    }

    private function health(): array
    {
        $lastCron = Setting::get('last_cron_at');
        $backups = glob(storage_path('app/backups/*.zip')) ?: [];
        return [
            ['Version', Version::current(), true],
            ['PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.2', '>=')],
            ['Scheduler (cron)', $lastCron ? \Carbon\Carbon::parse($lastCron)->diffForHumans() : __('Never ran – add the cron job'), $lastCron && \Carbon\Carbon::parse($lastCron)->gt(now()->subMinutes(20))],
            ['Last backup', $backups ? date('d M Y H:i', filemtime(end($backups))) : __('None yet'), (bool) $backups],
            ['Storage link', is_link(public_path('storage')) || is_dir(public_path('storage')) ? 'OK' : __('Missing – run php artisan storage:link'), is_link(public_path('storage')) || is_dir(public_path('storage'))],
            ['WhatsApp', app(WhatsAppService::class)->apiReady() ? __('Connected') : __('Link mode (no API)'), true],
            ['Meta ads', app(MetaAdsService::class)->ready() ? __('Connected') : __('Not connected'), app(MetaAdsService::class)->ready()],
            ['AI', app(AiService::class)->provider() ?: __('No key'), (bool) app(AiService::class)->provider()],
            ['HTTPS', request()->secure() ? 'OK' : __('Not secure'), request()->secure()],
        ];
    }

    public function saveIntegrations(Request $request)
    {
        $keys = ['claude_api_key', 'claude_model', 'openai_api_key', 'openai_model', 'gemini_api_key', 'gemini_model', 'ai_default_provider',
            'wa_mode', 'wa_access_token', 'wa_phone_number_id', 'wa_business_account_id', 'wa_app_secret', 'wa_daily_cap', 'wa_campaign_max',
            'engage_api_url', 'engage_api_key',
            'meta_access_token', 'meta_page_token', 'meta_app_secret', 'meta_ad_account_id', 'meta_page_id', 'meta_instagram_id', 'meta_graph_version', 'webhook_verify_token', 'ads_daily_cap', 'meta_leads_opt_in'];
        $request->validate(['wa_mode' => 'nullable|in:link,cloud,engage', 'ai_default_provider' => 'nullable|in:claude,openai,gemini', 'wa_daily_cap' => 'nullable|integer|min:0', 'ads_daily_cap' => 'nullable|numeric|min:0']);
        foreach ($keys as $k) {
            if (! $request->has($k)) {
                continue;
            }
            $v = $request->input($k);
            // Secret fields show as •••• – leave unchanged unless a new value was typed
            if (in_array($k, Setting::SECRET_KEYS, true) && ($v === null || $v === '' || str_starts_with((string) $v, '••••'))) {
                if ($request->boolean('clear_'.$k)) {
                    Setting::put($k, null);
                }
                continue;
            }
            Setting::put($k, $k === 'meta_leads_opt_in' ? $request->boolean($k) : $v);
        }
        if (! Setting::get('webhook_verify_token')) {
            Setting::put('webhook_verify_token', Str::random(32));
        }
        AuditLog::record('admin.integrations');
        return back()->with('ok', __('Integrations saved.'));
    }

    public function saveFeatures(Request $request)
    {
        $on = (array) $request->input('features', []);
        Setting::put('features_off', array_values(array_diff(array_keys(Feature::ALL), $on)));
        AuditLog::record('admin.features', null, ['on' => $on]);
        return back()->with('ok', __('Features saved.'));
    }

    public function saveThemes(Request $request)
    {
        $data = $request->validate(['theme_default' => 'required|in:'.implode(',', array_keys(Theme::THEMES)), 'accent_default' => 'nullable|in:'.implode(',', array_keys(Theme::ACCENTS)),
            'nav_style_default' => 'required|in:'.implode(',', array_keys(Theme::NAV_STYLES)), 'themes_enabled' => 'nullable|array']);
        Setting::putMany([
            'theme_default' => $data['theme_default'], 'accent_default' => $data['accent_default'] ?? null, 'nav_style_default' => $data['nav_style_default'],
            'themes_disabled' => array_values(array_diff(array_keys(Theme::THEMES), (array) ($data['themes_enabled'] ?? array_keys(Theme::THEMES)), [$data['theme_default']])),
            'theme_user_choice' => $request->boolean('theme_user_choice'), 'accent_user_choice' => $request->boolean('accent_user_choice'),
            'theme_staff_choice' => $request->boolean('theme_staff_choice'), 'theme_follow_system' => $request->boolean('theme_follow_system'),
            'theme_public_site' => $request->boolean('theme_public_site'),
        ]);
        return back()->with('ok', __('Theme settings saved.'));
    }

    public function saveAi(Request $request)
    {
        $data = $request->validate(['ai_monthly_token_limit' => 'required|integer|min:0', 'ai_fallback' => 'nullable|boolean', 'providers' => 'nullable|array', 'prices' => 'nullable|array']);
        Setting::put('ai_monthly_token_limit', (int) $data['ai_monthly_token_limit']);
        Setting::put('ai_fallback', $request->boolean('ai_fallback'));
        Setting::put('ai_feature_providers', array_filter((array) ($data['providers'] ?? [])));
        $prices = [];
        foreach ((array) ($data['prices'] ?? []) as $p => $v) {
            $prices[$p] = [(float) ($v[0] ?? 0), (float) ($v[1] ?? 0)];
        }
        if ($prices) {
            Setting::put('ai_prices', $prices);
        }
        return back()->with('ok', __('AI settings saved.'));
    }

    public function createMcpToken(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'user_id' => 'required|exists:users,id', 'can_write' => 'nullable|boolean', 'can_see_contacts' => 'nullable|boolean', 'days' => 'nullable|integer|min:1|max:365']);
        $raw = 'noor_'.Str::random(40);
        McpToken::create(['name' => $data['name'], 'user_id' => $data['user_id'], 'token_hash' => hash('sha256', $raw), 'prefix' => substr($raw, 0, 10),
            'can_write' => $request->boolean('can_write'), 'can_see_contacts' => $request->boolean('can_see_contacts'), 'expires_at' => ! empty($data['days']) ? now()->addDays((int) $data['days']) : null]);
        AuditLog::record('mcp.token_created', null, ['name' => $data['name']]);
        return back()->with('mcp_token', $raw)->with('ok', __('Token created. Copy it now – it will not be shown again.'));
    }

    public function revokeMcpToken(McpToken $token)
    {
        $token->update(['revoked_at' => now()]);
        AuditLog::record('mcp.token_revoked', $token);
        return back()->with('ok', __('Token revoked.'));
    }

    public function checkUpdate(Request $request)
    {
        if ($request->filled('update_manifest_url')) {
            Setting::put('update_manifest_url', $request->input('update_manifest_url'));
        }
        if ($request->filled('update_token') && ! str_starts_with($request->input('update_token'), '••••')) {
            Setting::put('update_token', $request->input('update_token'));
        }
        return back()->with('update_check', app(UpdateService::class)->check());
    }

    public function applyUpdate()
    {
        $check = app(UpdateService::class)->check();
        if (! ($check['available'] ?? false)) {
            return back()->with('bad', __('No update available.'));
        }
        $r = app(UpdateService::class)->apply($check['manifest'], auth()->id());
        AuditLog::record('app.update', null, ['to' => $check['manifest']['version'] ?? null, 'ok' => $r['ok']]);
        return back()->with($r['ok'] ? 'ok' : 'bad', implode(' · ', $r['log']));
    }

    public function backup()
    {
        $dir = storage_path('app/backups');
        @mkdir($dir, 0755, true);
        $file = app(UpdateService::class)->backup($dir);
        $final = $dir.'/backup-'.now()->format('Y-m-d-His').'.zip';
        rename($file, $final);
        AuditLog::record('app.backup');
        return response()->download($final);
    }

    public function test(string $service)
    {
        $msg = match ($service) {
            'ai' => ($r = app(AiService::class)->ask('assistant', 'Reply with the single word: OK', '', 10))['ok'] ? __('AI works: :t', ['t' => $r['text']]) : $r['error'],
            'whatsapp' => app(WhatsAppService::class)->apiReady() ? __('WhatsApp settings look complete. Send a message from the inbox to test.') : __('WhatsApp API is not fully set up.'),
            'meta' => app(MetaAdsService::class)->ready() ? __('Meta settings look complete.') : __('Meta is not fully set up.'),
            default => abort(404),
        };
        return back()->with('ok', $msg);
    }
}
