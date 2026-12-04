<?php

namespace App\Http\Middleware;

use App\Models\SiteKey;
use App\Support\Feature;
use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;

/** API key (nsk_…) from the broker's WordPress site; picks the broker. */
class SiteKeyAuth
{
    public function handle(Request $request, Closure $next)
    {
        $key = SiteKey::findValid($request->bearerToken() ?: $request->header('X-Noor-Key'));
        if (! $key || ! $key->tenant) {
            return response()->json(['ok' => false, 'error' => 'invalid_key', 'message' => 'The website key is wrong or was revoked. Create a new one in the CRM under Website (WordPress).'], 401);
        }
        Tenancy::set($key->tenant);
        if (! $key->tenant->canUse()) {
            return response()->json(['ok' => false, 'error' => 'subscription', 'message' => 'The CRM subscription has ended.'], 402);
        }
        if (! Feature::on('wordpress')) {
            return response()->json(['ok' => false, 'error' => 'disabled', 'message' => 'The WordPress connector is not in this plan or is switched off.'], 403);
        }
        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinutes(10))) {
            $key->forceFill(['last_used_at' => now()])->save();
        }
        $request->attributes->set('site_key', $key);
        $loc = $request->query('lang', $request->header('X-Noor-Lang'));
        app()->setLocale(in_array($loc, ['en', 'hi'], true) ? $loc : (\App\Models\Setting::get('default_locale', 'en')));
        return $next($request);
    }
}
