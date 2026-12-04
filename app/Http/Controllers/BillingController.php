<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use App\Services\BillingService;
use App\Support\Limits;
use App\Support\Tenancy;
use Illuminate\Http\Request;

/** The broker owner's plan, usage, renewals (Razorpay) and invoices. */
class BillingController extends Controller
{
    public function index()
    {
        $tenant = Tenancy::current();
        abort_unless($tenant, 404);
        $usage = [];
        foreach (array_keys(Plan::LIMITS) as $k) {
            $usage[$k] = ['used' => Limits::used($k), 'max' => Limits::max($k)];
        }
        return view('billing.index', ['title' => __('Billing'), 'subtitle' => __('Your plan, usage and invoices'), 'active' => 'billing',
            'tenant' => $tenant->load('plan'), 'plans' => Plan::where('active', true)->where(fn ($q) => $q->where('is_public', true)->orWhere('id', $tenant->plan_id))->orderBy('sort')->get(),
            'usage' => $usage, 'payments' => $tenant->payments()->with('plan')->where('status', 'paid')->latest('paid_at')->get(),
            'billing' => app(BillingService::class)]);
    }

    public function checkout(Request $request, BillingService $billing)
    {
        abort_unless($request->user()->isOwner(), 403);
        $tenant = Tenancy::current();
        $d = $request->validate(['plan_id' => 'required|exists:plans,id', 'cycle' => 'required|in:monthly,yearly']);
        $plan = Plan::where('active', true)->findOrFail($d['plan_id']);
        if (! $billing->razorpayReady()) {
            return response()->json(['message' => __('Online payment is not set up yet. Please pay by UPI or bank transfer and send the reference to :p.', ['p' => Setting::platform('platform_support_phone') ?: Setting::platform('platform_support_email', 'support')])], 422);
        }
        try {
            $pay = $billing->createOrder($tenant, $plan, $d['cycle']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json([
            'key' => Setting::platform('platform_razorpay_key'), 'order_id' => $pay->razorpay_order_id, 'amount' => (int) round($pay->total * 100), 'currency' => 'INR',
            'name' => Setting::platform('platform_name', 'NOOR Property CRM'), 'description' => $plan->name.' · '.__($d['cycle'] === 'yearly' ? 'Yearly' : 'Monthly'),
            'prefill' => ['name' => $request->user()->name, 'email' => $request->user()->email, 'contact' => $request->user()->phone ?: $tenant->phone],
            'verify_url' => route('billing.verify'),
        ]);
    }

    public function verify(Request $request, BillingService $billing)
    {
        $d = $request->validate(['razorpay_order_id' => 'required|string', 'razorpay_payment_id' => 'required|string', 'razorpay_signature' => 'required|string']);
        $pay = SubscriptionPayment::where('tenant_id', Tenancy::id())->where('razorpay_order_id', $d['razorpay_order_id'])->firstOrFail();
        if (! $billing->validCheckoutSignature($d['razorpay_order_id'], $d['razorpay_payment_id'], $d['razorpay_signature'])) {
            $pay->update(['status' => 'failed', 'note' => 'Signature check failed']);
            return response()->json(['message' => __('Payment could not be verified. If money was taken, it will be matched automatically within a few minutes.')], 422);
        }
        $billing->markPaid($pay, ['razorpay_payment_id' => $d['razorpay_payment_id']]);
        AuditLog::record('billing.paid', null, ['payment' => $pay->id]);
        session()->flash('ok', __('Thank you! Payment received. Your plan runs till :d.', ['d' => $pay->fresh()->period_end->format('d M Y')]));
        return response()->json(['ok' => true, 'redirect' => route('billing.index')]);
    }

    /** Razorpay webhook (payment.captured / order.paid) — catches payments where the browser closed before verify. */
    public function webhook(Request $request, BillingService $billing)
    {
        if (! $billing->validWebhookSignature($request->getContent(), (string) $request->header('X-Razorpay-Signature'))) {
            return response('Invalid signature', 401);
        }
        $orderId = $request->input('payload.payment.entity.order_id') ?: $request->input('payload.order.entity.id');
        $event = (string) $request->input('event');
        if ($orderId && in_array($event, ['payment.captured', 'order.paid'], true)) {
            $pay = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
            if ($pay) {
                $billing->markPaid($pay, ['razorpay_payment_id' => $request->input('payload.payment.entity.id')]);
            }
        }
        return response()->json(['ok' => true]);
    }

    public function invoice(SubscriptionPayment $payment)
    {
        $user = auth()->user();
        abort_unless($payment->status === 'paid' && ($user->isSuperAdmin() || $payment->tenant_id === $user->tenant_id), 404);
        return view('billing.invoice', ['p' => $payment->load(['tenant', 'plan'])]);
    }
}
