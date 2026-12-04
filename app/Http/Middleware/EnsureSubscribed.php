<?php

namespace App\Http\Middleware;

use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;

/** A broker whose trial or subscription has ended (after the grace days) can only reach Billing, Profile and Log out. */
class EnsureSubscribed
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        if ($user->isSuperAdmin()) {
            if (! Tenancy::current() && ! $request->routeIs('admin.*', 'platform.*', 'branding.*', 'profile*', 'locale', 'notifications.*')) {
                return redirect()->route('platform.tenants')->with('ok', __('Pick a broker to open their CRM.'));
            }
            return $next($request);
        }
        $tenant = Tenancy::current();
        if (! $tenant) {
            auth()->logout();
            return redirect('/login')->withErrors(['email' => __('This login is not linked to a broker account.')]);
        }
        if ($tenant->state() === 'suspended') {
            auth()->logout();
            return redirect('/login')->withErrors(['email' => __('This account is paused. Please contact :p.', ['p' => \App\Models\Setting::platform('platform_name', 'NOOR')])]);
        }
        if (! $tenant->canUse() && ! $request->routeIs('billing.*', 'profile*', 'locale')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your NOOR subscription has ended. Renew it in Billing.')], 402);
            }
            return redirect()->route('billing.index');
        }
        return $next($request);
    }
}
