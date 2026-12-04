<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\TenantProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Platform pages for new brokers: pricing and free-trial sign-up. */
class SignupController extends Controller
{
    public function pricing()
    {
        return view('platform-site.pricing', ['plans' => Plan::where('active', true)->where('is_public', true)->orderBy('sort')->get()]);
    }

    public function show(Request $request)
    {
        abort_unless(Setting::platform('platform_signup', true), 404);
        return view('platform-site.signup', ['plans' => Plan::where('active', true)->where('is_public', true)->orderBy('sort')->get(), 'chosen' => $request->query('plan')]);
    }

    public function store(Request $request)
    {
        abort_unless(Setting::platform('platform_signup', true), 404);
        $d = $request->validate([
            'business_name' => 'required|string|max:120', 'owner_name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')], 'phone' => 'required|string|min:10|max:15',
            'city' => 'nullable|string|max:80', 'password' => 'required|string|min:8|confirmed', 'plan' => 'nullable|exists:plans,slug',
            'agree' => 'accepted', 'website' => 'prohibited', // honeypot
        ]);
        $plan = $d['plan'] ? Plan::where('slug', $d['plan'])->where('is_public', true)->first() : null;
        [$tenant, $owner] = app(TenantProvisioner::class)->create($d + ['plan_id' => $plan?->id, 'locale' => app()->getLocale()]);
        AuditLog::record('platform.signup', null, ['tenant' => $tenant->id]);
        Auth::login($owner, true);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('ok', __('Welcome! Your :n-day free trial has started.', ['n' => max(0, (int) now()->diffInDays($tenant->trial_ends_at))]));
    }
}
