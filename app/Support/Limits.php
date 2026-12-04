<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\Property;
use App\Models\User;

/** Plan limits for the current broker (null = no limit). */
class Limits
{
    public static function used(string $key): int
    {
        return match ($key) {
            'max_users' => User::where('active', true)->where('role', '!=', 'super_admin')->count(),
            'max_properties' => Property::whereNotIn('status', ['sold', 'rented', 'archived'])->count(),
            'max_leads' => Lead::count(),
            'capture_monthly' => \App\Models\CapturedListing::where('created_at', '>=', now()->startOfMonth())->count(),
            'ai_tokens_monthly' => (int) app(\App\Services\AiService::class)->usageThisMonth()['tokens'],
            default => 0,
        };
    }

    public static function max(string $key): ?int
    {
        return Tenancy::current()?->limit($key);
    }

    /** True when adding $adding more would go over the plan. */
    public static function reached(string $key, int $adding = 1): bool
    {
        $max = static::max($key);
        return $max !== null && static::used($key) + $adding > $max;
    }

    public static function message(string $key): string
    {
        return __('Your plan allows :n :what. Upgrade in Billing to add more.', ['n' => static::max($key), 'what' => \App\Models\Plan::limitText($key)]);
    }

    /** Aborts the request back to the form with the upgrade message. */
    public static function guard(string $key, int $adding = 1): void
    {
        if (static::reached($key, $adding)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['limit' => static::message($key)]);
        }
    }
}
