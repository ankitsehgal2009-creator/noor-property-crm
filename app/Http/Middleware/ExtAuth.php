<?php

namespace App\Http\Middleware;

use App\Models\ExtToken;
use Closure;
use Illuminate\Http\Request;

/** Bearer pcx_ token from the Chrome extension. */
class ExtAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = ExtToken::findValid($request->bearerToken());
        $tenant = $token && $token->tenant_id ? \App\Models\Tenant::find($token->tenant_id) : null;
        if ($token && (! $tenant || ! $tenant->canUse())) {
            return response()->json(['ok' => false, 'error' => 'subscription', 'message' => 'Your NOOR subscription has ended or is paused. Renew it in the CRM under Billing.'], 402);
        }
        \App\Support\Tenancy::set($tenant);
        if (! $token) {
            return response()->json(['ok' => false, 'error' => 'unauthenticated', 'message' => 'Your sign-in has ended. Please sign in again.'], 401);
        }
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }
        auth()->setUser($token->user);
        $request->attributes->set('ext_token', $token);
        return $next($request);
    }
}
