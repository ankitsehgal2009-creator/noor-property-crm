<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\ShareLink;
use App\Models\Tenant;
use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;

/**
 * Decides which broker this request is for, before route-model binding runs:
 * 1. a signed-in broker user → their broker; 2. a super admin → the broker picked in the switcher (if any);
 * 3. otherwise the website domain (custom domain or sub-domain), a private client link, or the platform's default broker.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next)
    {
        Tenancy::set($this->resolve($request));
        return $next($request);
    }

    private function resolve(Request $request): ?Tenant
    {
        $user = $request->user();
        if ($user && $user->tenant_id) {
            return Tenant::find($user->tenant_id);
        }
        if ($user && $user->isSuperAdmin() && $request->is('app', 'app/*', 'extension/*') && ($id = $request->session()->get('admin_tenant_id'))) {
            return Tenant::find($id);
        }
        if ($user && $user->isSuperAdmin() && $request->is('app', 'app/*')) {
            return null; // platform level
        }

        $host = strtolower(preg_replace('/^www\./', '', $request->getHost()));
        if ($t = Tenant::where('domain', $host)->orWhere('domain', 'www.'.$host)->first()) {
            return $t;
        }
        if ($request->is('for/*') && ($link = ShareLink::withoutGlobalScope('tenant')->where('token', $request->segment(2))->first())) {
            return Tenant::find($link->tenant_id);
        }
        if (($id = Setting::platform('platform_default_tenant_id')) && ($t = Tenant::find($id))) {
            return $t;
        }
        // A single-broker install behaves exactly like before.
        return Tenant::count() === 1 ? Tenant::first() : null;
    }
}
