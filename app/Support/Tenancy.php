<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Which broker (tenant) this request works for. Set by middleware from the signed-in user, the website domain,
 * an API key, or the super admin's broker switcher. Null means platform level (super admin, console).
 */
class Tenancy
{
    /** Tables that carry a tenant_id (kept in step with the 2026_12_04_000005 migration). */
    public const TABLES = ['users', 'settings', 'audit_logs', 'notifications_inbox', 'contacts', 'properties', 'property_images', 'property_price_history',
        'leads', 'lead_activities', 'tasks', 'site_visits', 'deals', 'payments', 'documents', 'share_links', 'rate_rules', 'competitor_listings',
        'whatsapp_templates', 'whatsapp_messages', 'campaigns', 'social_posts', 'automation_rules', 'automation_runs', 'ai_usage_logs', 'mcp_tokens',
        'ext_tokens', 'captured_listings', 'site_keys'];

    private static ?Tenant $tenant = null;

    public static function set(?Tenant $tenant): void
    {
        if (self::$tenant?->id !== $tenant?->id) {
            self::$tenant = $tenant;
            \App\Models\Setting::flushMemo();
        }
    }

    public static function current(): ?Tenant
    {
        return self::$tenant;
    }

    public static function id(): ?int
    {
        return self::$tenant?->id;
    }

    /** Runs $fn inside each active broker, e.g. for scheduled jobs. */
    public static function each(callable $fn, bool $activeOnly = true): void
    {
        $before = self::$tenant;
        foreach (Tenant::query()->when($activeOnly, fn ($q) => $q->where('status', 'active'))->orderBy('id')->get() as $t) {
            self::set($t);
            try {
                $fn($t);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        self::set($before);
    }

    /** Runs $fn for one broker and puts the previous one back. */
    public static function run(?Tenant $tenant, callable $fn): mixed
    {
        $before = self::$tenant;
        self::set($tenant);
        try {
            return $fn();
        } finally {
            self::set($before);
        }
    }
}
