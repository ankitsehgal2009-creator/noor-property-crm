<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $fillable = ['tenant_id', 'plan_id', 'cycle', 'amount', 'tax', 'total', 'method', 'status', 'reference', 'razorpay_order_id', 'razorpay_payment_id',
        'invoice_no', 'period_start', 'period_end', 'paid_at', 'recorded_by', 'note'];

    protected function casts(): array
    {
        return ['period_start' => 'datetime', 'period_end' => 'datetime', 'paid_at' => 'datetime', 'amount' => 'float', 'tax' => 'float', 'total' => 'float'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function plan() { return $this->belongsTo(Plan::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by')->withoutGlobalScope('tenant'); }

    public static function nextInvoiceNo(): string
    {
        $prefix = (Setting::platform('invoice_prefix') ?: 'NOOR').'/'.now()->format('y').'-';
        $n = static::where('invoice_no', 'like', $prefix.'%')->count() + 1;
        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
