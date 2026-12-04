<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\TenantProvisioner;
use App\Support\Feature;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Platform admin (super admin): brokers, plans, subscriptions, payments and platform settings. */
class PlatformController extends Controller
{
    private function view(string $name, array $data)
    {
        return view('platform.'.$name, $data + ['active' => match ($name) { 'tenants', 'tenant', 'tenant-form' => 'brokers', 'plans' => 'plans', 'payments' => 'payments', 'settings' => 'platform_settings', default => 'platform' }]);
    }

    public function overview()
    {
        $tenants = Tenant::with('plan')->get();
        $mrr = $tenants->filter(fn ($t) => $t->state() === 'active' && ! $t->onTrial())->sum(fn ($t) => $t->billing_cycle === 'yearly' ? $t->price('yearly') / 12 : $t->price('monthly'));
        $paid = SubscriptionPayment::where('status', 'paid');
        return $this->view('overview', ['title' => __('Platform'), 'subtitle' => Setting::platform('platform_name', 'NOOR Property CRM'),
            'counts' => $tenants->groupBy(fn ($t) => $t->state())->map->count(), 'total' => $tenants->count(), 'mrr' => $mrr,
            'thisMonth' => (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
            'thisYear' => (clone $paid)->where('paid_at', '>=', now()->startOfYear())->sum('total'),
            'expiring' => $tenants->filter(fn ($t) => ($d = $t->daysLeft()) !== null && $d <= 7)->sortBy(fn ($t) => $t->daysLeft())->take(10),
            'recentPayments' => SubscriptionPayment::with(['tenant', 'plan'])->where('status', 'paid')->latest('paid_at')->limit(8)->get(),
            'newest' => Tenant::with('plan')->latest()->limit(6)->get()]);
    }

    /* ---------------- brokers ---------------- */

    public function tenants(Request $request)
    {
        $state = $request->input('state');
        $list = Tenant::with('plan')->withCount(['users'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')->orWhere('city', 'like', '%'.$request->q.'%')))
            ->when($request->filled('plan'), fn ($q) => $q->where('plan_id', $request->plan))
            ->latest()->get()
            ->when($state, fn ($c) => $c->filter(fn ($t) => $t->state() === $state));
        return $this->view('tenants', ['title' => __('Brokers'), 'subtitle' => __('Every broker account on the platform'), 'tenants' => $list,
            'plans' => Plan::orderBy('sort')->get(), 'state' => $state]);
    }

    public function create()
    {
        return $this->view('tenant-form', ['title' => __('Add broker'), 'subtitle' => __('Creates the account and the owner login'), 'tenant' => new Tenant(['billing_cycle' => 'monthly']),
            'plans' => Plan::orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'business_name' => 'required|string|max:120', 'owner_name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')], 'phone' => 'nullable|string|max:20', 'city' => 'nullable|string|max:80',
            'plan_id' => 'required|exists:plans,id', 'billing_cycle' => 'required|in:monthly,yearly', 'trial_days' => 'required|integer|min:0|max:365',
            'subscription_ends_at' => 'nullable|date', 'domain' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', Rule::unique('tenants', 'domain')],
            'password' => 'nullable|string|min:8', 'notes' => 'nullable|string|max:2000',
        ]);
        [$tenant, $owner, $pw] = app(TenantProvisioner::class)->create($d);
        AuditLog::record('platform.tenant_created', null, ['tenant' => $tenant->id]);
        return redirect()->route('platform.tenants.show', $tenant)->with('ok', $pw
            ? __('Broker created. Owner login: :e / :p (share privately).', ['e' => $owner->email, 'p' => $pw])
            : __('Broker created.'));
    }

    public function show(Tenant $tenant)
    {
        $usage = Tenancy::run($tenant, fn () => [
            'max_users' => \App\Support\Limits::used('max_users'), 'max_properties' => \App\Support\Limits::used('max_properties'),
            'max_leads' => \App\Support\Limits::used('max_leads'), 'capture_monthly' => \App\Support\Limits::used('capture_monthly'),
            'ai_tokens_monthly' => \App\Support\Limits::used('ai_tokens_monthly'),
        ]);
        return $this->view('tenant', ['title' => $tenant->name, 'subtitle' => __('Broker account'), 'tenant' => $tenant->load('plan'),
            'users' => $tenant->users()->orderBy('role')->get(), 'payments' => $tenant->payments()->with('plan')->latest()->get(),
            'plans' => Plan::orderBy('sort')->get(), 'usage' => $usage, 'billing' => app(BillingService::class),
            'stats' => Tenancy::run($tenant, fn () => ['leads' => Lead::count(), 'properties' => Property::count(), 'last_login' => User::max('last_login_at')])]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120', 'slug' => ['required', 'alpha_dash', 'max:60', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'owner_name' => 'nullable|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:20', 'city' => 'nullable|string|max:80',
            'gstin' => 'nullable|string|max:20', 'plan_id' => 'required|exists:plans,id', 'billing_cycle' => 'required|in:monthly,yearly',
            'trial_ends_at' => 'nullable|date', 'subscription_ends_at' => 'nullable|date', 'custom_price' => 'nullable|numeric|min:0',
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', Rule::unique('tenants', 'domain')->ignore($tenant->id)],
            'status' => 'required|in:active,suspended', 'notes' => 'nullable|string|max:2000',
        ]);
        $d['domain'] = $d['domain'] ? strtolower($d['domain']) : null;
        $tenant->update($d);
        AuditLog::record('platform.tenant_updated', null, ['tenant' => $tenant->id]);
        return back()->with('ok', __('Saved.'));
    }

    public function extend(Request $request, Tenant $tenant)
    {
        $d = $request->validate(['days' => 'required|integer|min:1|max:1095', 'what' => 'required|in:trial,subscription']);
        $field = $d['what'] === 'trial' ? 'trial_ends_at' : 'subscription_ends_at';
        $from = $tenant->{$field} && $tenant->{$field}->isFuture() ? $tenant->{$field}->copy() : now();
        $tenant->update([$field => $from->addDays((int) $d['days'])->endOfDay(), 'status' => 'active']);
        AuditLog::record('platform.tenant_extended', null, ['tenant' => $tenant->id] + $d);
        return back()->with('ok', __('Extended till :d.', ['d' => $tenant->{$field}->format('d M Y')]));
    }

    public function open(Request $request, Tenant $tenant)
    {
        $request->session()->put('admin_tenant_id', $tenant->id);
        AuditLog::record('platform.tenant_opened', null, ['tenant' => $tenant->id]);
        return redirect()->route('dashboard');
    }

    public function leave(Request $request)
    {
        $id = $request->session()->pull('admin_tenant_id');
        return $id ? redirect()->route('platform.tenants.show', $id) : redirect()->route('platform.overview');
    }

    public function resetOwner(Tenant $tenant)
    {
        $owner = $tenant->owner;
        abort_unless($owner, 404);
        $pw = Str::password(10, symbols: false);
        $owner->update(['password' => $pw, 'active' => true]);
        AuditLog::record('platform.owner_password_reset', null, ['tenant' => $tenant->id]);
        return back()->with('ok', __('New owner password for :e: :p (share privately).', ['e' => $owner->email, 'p' => $pw]));
    }

    public function destroy(Request $request, Tenant $tenant)
    {
        $request->validate(['confirm' => 'required|in:'.$tenant->slug]);
        \DB::transaction(function () use ($tenant) {
            foreach (Tenancy::TABLES as $t) {
                \DB::table($t)->where('tenant_id', $tenant->id)->delete();
            }
            \DB::table('subscription_payments')->where('tenant_id', $tenant->id)->delete();
            $tenant->delete();
        });
        AuditLog::record('platform.tenant_deleted', null, ['tenant' => $tenant->id, 'name' => $tenant->name]);
        return redirect()->route('platform.tenants')->with('ok', __('Broker and all their data deleted.'));
    }

    public function recordPayment(Request $request, Tenant $tenant)
    {
        $d = $request->validate(['plan_id' => 'required|exists:plans,id', 'cycle' => 'required|in:monthly,yearly', 'amount' => 'required|numeric|min:0',
            'tax' => 'nullable|numeric|min:0', 'method' => 'required|in:upi,bank,cash,cheque,razorpay,free', 'reference' => 'nullable|string|max:120', 'note' => 'nullable|string|max:500']);
        $pay = app(BillingService::class)->recordManual($tenant, $d, $request->user());
        AuditLog::record('platform.payment_recorded', null, ['tenant' => $tenant->id, 'payment' => $pay->id]);
        return back()->with('ok', __('Payment recorded. Plan runs till :d.', ['d' => $pay->period_end->format('d M Y')]));
    }

    /* ---------------- plans ---------------- */

    public function plans()
    {
        return $this->view('plans', ['title' => __('Plans'), 'subtitle' => __('Prices, limits and modules for each plan'), 'plans' => Plan::withCount('tenants')->orderBy('sort')->get(),
            'features' => Feature::ALL]);
    }

    public function savePlan(Request $request, ?Plan $plan = null)
    {
        $plan ??= new Plan();
        $d = $request->validate([
            'name' => 'required|string|max:60', 'slug' => ['required', 'alpha_dash', 'max:60', Rule::unique('plans', 'slug')->ignore($plan->id)], 'tagline' => 'nullable|string|max:160',
            'price_monthly' => 'required|numeric|min:0', 'price_yearly' => 'required|numeric|min:0', 'trial_days' => 'required|integer|min:0|max:365',
            'max_users' => 'nullable|integer|min:1', 'max_properties' => 'nullable|integer|min:1', 'max_leads' => 'nullable|integer|min:1',
            'ai_tokens_monthly' => 'nullable|integer|min:0', 'capture_monthly' => 'nullable|integer|min:0', 'sort' => 'nullable|integer|min:0|max:999',
            'features' => 'nullable|array', 'features.*' => 'in:'.implode(',', array_keys(Feature::ALL)),
        ]);
        $d['features'] = array_values($d['features'] ?? []);
        foreach (['white_label', 'custom_domain', 'is_public', 'active'] as $b) {
            $d[$b] = $request->boolean($b);
        }
        $plan->fill($d)->save();
        AuditLog::record('platform.plan_saved', null, ['plan' => $plan->id]);
        return back()->with('ok', __('Plan saved.'));
    }

    /* ---------------- payments ---------------- */

    public function payments(Request $request)
    {
        $q = SubscriptionPayment::with(['tenant', 'plan'])
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status), fn ($w) => $w->where('status', '!=', 'created'))
            ->when($request->filled('method'), fn ($w) => $w->where('method', $request->method))
            ->when($request->filled('from'), fn ($w) => $w->where('paid_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($w) => $w->where('paid_at', '<=', $request->date('to')->endOfDay()));
        if ($request->query('export') === 'csv') {
            $rows = $q->latest()->get();
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Invoice', 'Date', 'Broker', 'GSTIN', 'Plan', 'Cycle', 'Amount', 'GST', 'Total', 'Method', 'Reference', 'Status']);
                foreach ($rows as $p) {
                    fputcsv($out, [$p->invoice_no, $p->paid_at?->format('Y-m-d'), $p->tenant?->name, $p->tenant?->gstin, $p->plan?->name, $p->cycle, $p->amount, $p->tax, $p->total, $p->method, $p->reference ?: $p->razorpay_payment_id, $p->status]);
                }
                fclose($out);
            }, 'noor-payments-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }
        return $this->view('payments', ['title' => __('Payments'), 'subtitle' => __('Subscription payments from brokers'), 'payments' => $q->latest()->paginate(40)->withQueryString(),
            'total' => (clone $q)->where('status', 'paid')->sum('total')]);
    }

    /* ---------------- platform settings ---------------- */

    public const SETTING_TABS = ['general' => 'General', 'billing' => 'Billing & Razorpay', 'signup' => 'Sign-up & website', 'email' => 'Email'];

    public function settings(string $tab = 'general')
    {
        abort_unless(isset(self::SETTING_TABS[$tab]), 404);
        return $this->view('settings', ['title' => __('Platform settings'), 'subtitle' => __(self::SETTING_TABS[$tab]), 'tab' => $tab, 'tabs' => self::SETTING_TABS,
            'plans' => Plan::orderBy('sort')->get(), 'tenants' => Tenant::orderBy('name')->get(), 'billing' => app(BillingService::class)]);
    }

    public function saveSettings(Request $request, string $tab)
    {
        $fields = match ($tab) {
            'general' => ['platform_name' => 'required|string|max:80', 'platform_support_email' => 'nullable|email', 'platform_support_phone' => 'nullable|string|max:20',
                'platform_credit_text' => 'nullable|string|max:120', 'platform_white_label_hides_credit' => 'nullable|boolean', 'platform_default_tenant_id' => 'nullable|exists:tenants,id'],
            'billing' => ['platform_razorpay_key' => 'nullable|string|max:60', 'platform_razorpay_secret' => 'nullable|string|max:120', 'platform_razorpay_webhook_secret' => 'nullable|string|max:120',
                'platform_gst_pct' => 'required|numeric|min:0|max:40', 'platform_grace_days' => 'required|integer|min:0|max:60', 'platform_invoice_prefix' => 'required|string|max:12',
                'platform_invoice_name' => 'nullable|string|max:120', 'platform_invoice_address' => 'nullable|string|max:400', 'platform_invoice_gstin' => 'nullable|string|max:20',
                'platform_upi_id' => 'nullable|string|max:80', 'platform_bank_details' => 'nullable|string|max:400'],
            'signup' => ['platform_signup' => 'nullable|boolean', 'platform_trial_plan' => 'nullable|exists:plans,slug', 'platform_landing_title' => 'nullable|string|max:120',
                'platform_landing_text' => 'nullable|string|max:600', 'platform_landing_points' => 'nullable|string|max:1500', 'platform_terms_url' => 'nullable|url'],
            'email' => ['platform_mail_from_name' => 'nullable|string|max:80', 'platform_mail_from' => 'nullable|email', 'platform_smtp_host' => 'nullable|string|max:120',
                'platform_smtp_port' => 'nullable|integer', 'platform_smtp_user' => 'nullable|string|max:120', 'platform_smtp_password' => 'nullable|string|max:200',
                'platform_smtp_encryption' => 'nullable|in:tls,ssl,none'],
            default => abort(404),
        };
        $data = $request->validate($fields + ['platform_logo' => 'nullable|image|max:2048']);
        foreach ($fields as $k => $rule) {
            $v = str_contains($rule, 'boolean') ? $request->boolean($k) : ($data[$k] ?? null);
            if (in_array($k, Setting::SECRET_KEYS, true) && ($v === null || $v === '' || str_starts_with((string) $v, '••••'))) {
                continue;
            }
            Setting::putPlatform($k, $v);
        }
        if ($request->hasFile('platform_logo')) {
            Setting::putPlatform('platform_logo', $request->file('platform_logo')->store('branding', 'public'));
        }
        AuditLog::record('platform.settings.'.$tab);
        return back()->with('ok', __('Settings saved.'));
    }
}
