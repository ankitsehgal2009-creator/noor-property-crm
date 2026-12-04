<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Subscriptions: Razorpay orders and checks, manual payments, invoices and renewal reminders. */
class BillingService
{
    public function razorpayReady(): bool
    {
        return (bool) (Setting::platform('platform_razorpay_key') && Setting::platform('platform_razorpay_secret'));
    }

    public function taxPct(): float
    {
        return (float) Setting::platform('platform_gst_pct', 18);
    }

    /** @return array{amount: float, tax: float, total: float} */
    public function quote(Tenant $tenant, Plan $plan, string $cycle): array
    {
        $amount = $tenant->plan_id === $plan->id && $tenant->custom_price !== null ? $tenant->custom_price : $plan->price($cycle);
        if ($tenant->plan_id === $plan->id && $tenant->custom_price !== null && $cycle === 'yearly' && $tenant->billing_cycle !== 'yearly') {
            $amount = $plan->price('yearly');
        }
        $tax = round($amount * $this->taxPct() / 100, 2);
        return ['amount' => round($amount, 2), 'tax' => $tax, 'total' => round($amount + $tax, 2)];
    }

    /** Creates a Razorpay order and a pending payment row. */
    public function createOrder(Tenant $tenant, Plan $plan, string $cycle): SubscriptionPayment
    {
        $q = $this->quote($tenant, $plan, $cycle);
        $pay = SubscriptionPayment::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'cycle' => $cycle, 'method' => 'razorpay', 'status' => 'created'] + $q);
        $res = Http::withBasicAuth((string) Setting::platform('platform_razorpay_key'), (string) Setting::platform('platform_razorpay_secret'))
            ->timeout(20)->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round($q['total'] * 100), 'currency' => 'INR', 'receipt' => 'sub_'.$pay->id,
                'notes' => ['tenant_id' => (string) $tenant->id, 'plan' => $plan->slug, 'cycle' => $cycle, 'payment_id' => (string) $pay->id],
            ]);
        if (! $res->successful() || ! $res->json('id')) {
            $pay->update(['status' => 'failed', 'note' => mb_substr((string) $res->json('error.description', 'Razorpay error'), 0, 250)]);
            throw new \DomainException(__('Could not start the payment: :e', ['e' => $res->json('error.description', 'Razorpay error')]));
        }
        $pay->update(['razorpay_order_id' => $res->json('id')]);
        return $pay;
    }

    public function validCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) Setting::platform('platform_razorpay_secret'));
        return hash_equals($expected, $signature);
    }

    public function validWebhookSignature(string $body, string $signature): bool
    {
        $secret = (string) Setting::platform('platform_razorpay_webhook_secret');
        return $secret !== '' && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /** Marks a payment paid (once) and extends the broker's subscription. */
    public function markPaid(SubscriptionPayment $pay, array $extra = []): SubscriptionPayment
    {
        if ($pay->status === 'paid') {
            return $pay;
        }
        $tenant = $pay->tenant;
        $start = $tenant->subscription_ends_at && $tenant->subscription_ends_at->isFuture() ? $tenant->subscription_ends_at->copy() : now();
        if ($pay->plan_id && $pay->plan_id !== $tenant->plan_id) {
            $tenant->update(['plan_id' => $pay->plan_id, 'custom_price' => null]);
        }
        $end = $tenant->extend($pay->cycle);
        $pay->update($extra + ['status' => 'paid', 'paid_at' => now(), 'period_start' => $start, 'period_end' => $end,
            'invoice_no' => $pay->invoice_no ?: SubscriptionPayment::nextInvoiceNo()]);
        Tenancy::run($tenant, fn () => InboxNotification::toOwners(__('Payment received: :amt. Your plan runs till :d.', ['amt' => '₹'.number_format($pay->total), 'd' => $end->format('d M Y')])));
        return $pay;
    }

    /** Records a payment taken outside Razorpay (UPI, bank, cash) from the Admin portal. */
    public function recordManual(Tenant $tenant, array $d, ?User $by): SubscriptionPayment
    {
        $plan = Plan::find($d['plan_id'] ?? $tenant->plan_id);
        $amount = (float) $d['amount'];
        $tax = isset($d['tax']) ? (float) $d['tax'] : round($amount * $this->taxPct() / 100, 2);
        $pay = SubscriptionPayment::create(['tenant_id' => $tenant->id, 'plan_id' => $plan?->id, 'cycle' => $d['cycle'], 'amount' => $amount, 'tax' => $tax,
            'total' => $amount + $tax, 'method' => $d['method'], 'reference' => $d['reference'] ?? null, 'note' => $d['note'] ?? null, 'recorded_by' => $by?->id, 'status' => 'created']);
        return $this->markPaid($pay);
    }

    /** Daily: reminders 7, 3 and 1 days before the trial or plan ends, and on the day. */
    public function sendReminders(): void
    {
        foreach (Tenant::where('status', 'active')->get() as $t) {
            $days = $t->daysLeft();
            if ($days === null || ! in_array($days, [7, 3, 1, 0, -1], true)) {
                continue;
            }
            $what = $t->onTrial() ? __('free trial') : __('subscription');
            $msg = $days > 0 ? __('Your :what ends in :n days. Renew in Billing to keep using the CRM.', ['what' => $what, 'n' => $days])
                : ($days === 0 ? __('Your :what ends today. Renew in Billing to keep using the CRM.', ['what' => $what])
                : __('Your :what has ended. Renew in Billing — the CRM locks after :g days.', ['what' => $what, 'g' => (int) Setting::platform('platform_grace_days', 3)]));
            Tenancy::run($t, fn () => InboxNotification::toOwners($msg));
            $email = $t->email ?: $t->owner?->email;
            if ($email) {
                try {
                    Mail::raw($msg."\n\n".url('/app/billing'), fn ($m) => $m->to($email)->subject(Setting::platform('platform_name', 'NOOR').': '.$msg));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
