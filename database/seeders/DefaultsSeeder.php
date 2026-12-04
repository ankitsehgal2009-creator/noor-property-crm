<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Safe defaults: message templates in English and Hindi, starter automation rules, theme settings. */
class DefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = ['theme_default' => 'frosted', 'nav_style_default' => 'dock', 'theme_user_choice' => true, 'accent_user_choice' => true,
            'watermark_enabled' => true, 'watermark_position' => 'bottom_right', 'watermark_opacity' => 60, 'watermark_size' => 22,
            'seo_auto' => true, 'seo_require_approval' => true, 'site_show_prices' => true, 'wa_mode' => 'link', 'wa_require_opt_in' => true,
            'ai_monthly_token_limit' => 2000000, 'ai_fallback' => true, 'ads_daily_cap' => 2000, 'posts_need_approval' => true,
            'payment_reminder_days' => 3, 'digest_email' => true, 'digest_time' => '08:00', 'default_commission_pct' => 1, 'share_link_days' => 30];
        foreach ($defaults as $k => $v) {
            if (Setting::get($k) === null) {
                Setting::put($k, $v);
            }
        }

        $this->plans();
        // Each broker gets their own templates and rules when the account is made (TenantProvisioner).
        foreach (\App\Models\Tenant::all() as $t) {
            \App\Support\Tenancy::run($t, fn () => app(\App\Services\TenantProvisioner::class)->defaults());
        }
    }

    private function plans(): void
    {
        if (\App\Models\Plan::count()) {
            return;
        }
        $all = array_keys(\App\Support\Feature::ALL);
        \App\Models\Plan::create(['name' => 'Starter', 'slug' => 'starter', 'tagline' => 'For a single broker getting organised', 'price_monthly' => 999, 'price_yearly' => 9990,
            'trial_days' => 14, 'max_users' => 2, 'max_properties' => 100, 'max_leads' => 1000, 'ai_tokens_monthly' => 200000, 'capture_monthly' => 300, 'sort' => 1,
            'features' => ['public_site', 'wordpress', 'competitors', 'capture', 'automations', 'documents', 'reports', 'ai']]);
        \App\Models\Plan::create(['name' => 'Pro', 'slug' => 'pro', 'tagline' => 'For a broker with a team', 'price_monthly' => 2499, 'price_yearly' => 24990,
            'trial_days' => 14, 'max_users' => 10, 'max_properties' => 1000, 'max_leads' => 20000, 'ai_tokens_monthly' => 2000000, 'capture_monthly' => 3000, 'sort' => 2,
            'features' => $all]);
        \App\Models\Plan::create(['name' => 'Agency', 'slug' => 'agency', 'tagline' => 'Your own brand, no limits', 'price_monthly' => 5999, 'price_yearly' => 59990,
            'trial_days' => 14, 'features' => $all, 'white_label' => true, 'custom_domain' => true, 'sort' => 3]);
    }
}
