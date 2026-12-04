<?php

namespace App\Support;

use App\Models\CapturedListing;
use App\Models\Setting;
use App\Models\User;

/** Settings and the profile the Chrome extension shows. */
class Capture
{
    public const PORTALS = [
        ['host' => '99acres.com', 'name' => '99acres'], ['host' => 'magicbricks.com', 'name' => 'MagicBricks'], ['host' => 'housing.com', 'name' => 'Housing.com'],
        ['host' => 'nobroker.in', 'name' => 'NoBroker'], ['host' => 'squareyards.com', 'name' => 'Square Yards'], ['host' => 'makaan.com', 'name' => 'Makaan'],
        ['host' => 'realestateindia.com', 'name' => 'RealEstateIndia'], ['host' => 'commonfloor.com', 'name' => 'CommonFloor'], ['host' => 'proptiger.com', 'name' => 'PropTiger'],
        ['host' => 'quikr.com', 'name' => 'Quikr'], ['host' => 'olx.in', 'name' => 'OLX'],
    ];

    public const EXT_VERSION = '1.1.0';

    public static function monthlyLimit(): ?int
    {
        $v = Setting::get('capture_monthly_limit');
        $own = is_numeric($v) && (int) $v > 0 ? (int) $v : null;
        $plan = Limits::max('capture_monthly');
        return $plan === null ? $own : ($own === null ? $plan : min($own, $plan));
    }

    public static function usedThisMonth(): int
    {
        return CapturedListing::where('created_at', '>=', now()->startOfMonth())->count();
    }

    public static function subscription(): array
    {
        $limit = static::monthlyLimit();
        $used = static::usedThisMonth();
        $on = Feature::on('capture');
        return ['allowed' => $on, 'plan' => Tenancy::current()?->plan?->name ?: (Setting::get('business_short') ?: 'NOOR'), 'monthly_limit' => $limit, 'used' => $used,
            'remaining' => $limit === null ? null : max(0, $limit - $used), 'resets_on' => now()->startOfMonth()->addMonth()->toDateString(),
            'reason' => $on ? null : __('Property Capture is switched off. Ask your admin to turn it on.'), 'upgrade_url' => route('capture.extension')];
    }

    public static function config(): array
    {
        return ['enabled' => Feature::on('capture'), 'portals' => static::PORTALS, 'min_version' => Setting::get('capture_min_version') ?: '1.1.0',
            'max_pages' => (int) (Setting::get('capture_max_pages') ?: 10), 'min_delay_seconds' => (int) (Setting::get('capture_delay') ?: 6), 'max_scrolls' => 8,
            'max_items_per_upload' => 50,
            'challenge_words' => ['captcha', 'are you a robot', 'verify you are human', 'unusual traffic', 'access denied', 'security check', 'press and hold']];
    }

    public static function profile(User $u): array
    {
        $ws = ['id' => 1, 'name' => Setting::get('business_name') ?: 'NOOR Property'];
        return ['ok' => true,
            'user' => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => __(ucfirst(str_replace('_', ' ', $u->role))), 'avatar' => null],
            'workspace' => $ws, 'workspaces' => [$ws], 'subscription' => static::subscription(), 'config' => static::config(),
            'urls' => ['dashboard' => route('dashboard'), 'captures' => route('capture.index'), 'billing' => route('capture.extension')]];
    }
}
