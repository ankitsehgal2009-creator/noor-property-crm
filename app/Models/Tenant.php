<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One broker business on the platform. */
class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'domain', 'owner_name', 'email', 'phone', 'city', 'gstin', 'status', 'plan_id', 'billing_cycle', 'trial_ends_at',
        'subscription_ends_at', 'custom_price', 'notes'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'subscription_ends_at' => 'datetime', 'custom_price' => 'float'];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $t) {
            $base = Str::slug($t->slug ?: $t->name) ?: 'broker';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            $t->slug = Str::limit($slug, 60, '');
        });
    }

    public function plan() { return $this->belongsTo(Plan::class); }
    public function users() { return $this->hasMany(User::class)->withoutGlobalScope('tenant'); }
    public function payments() { return $this->hasMany(SubscriptionPayment::class); }
    public function owner() { return $this->hasOne(User::class)->withoutGlobalScope('tenant')->where('role', 'owner')->oldest('id'); }

    public function onTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture() && (! $this->subscription_ends_at || $this->subscription_ends_at->lt($this->trial_ends_at));
    }

    /** The date the broker can use the CRM until (trial or paid), null = no end. */
    public function accessEndsAt(): ?Carbon
    {
        $dates = array_filter([$this->trial_ends_at, $this->subscription_ends_at]);
        if (! $dates) {
            return null;
        }
        return collect($dates)->max();
    }

    /** active, trial, grace, expired, suspended */
    public function state(): string
    {
        if ($this->status === 'suspended') {
            return 'suspended';
        }
        $end = $this->accessEndsAt();
        if (! $end) {
            return 'active';
        }
        if ($end->isFuture()) {
            return $this->onTrial() ? 'trial' : 'active';
        }
        $grace = (int) Setting::platform('platform_grace_days', 3);
        return $end->copy()->addDays($grace)->isFuture() ? 'grace' : 'expired';
    }

    public function canUse(): bool
    {
        return in_array($this->state(), ['active', 'trial', 'grace'], true);
    }

    public function daysLeft(): ?int
    {
        $end = $this->accessEndsAt();
        return $end ? (int) floor(now()->diffInDays($end, false)) : null;
    }

    public function price(?string $cycle = null): float
    {
        $cycle ??= $this->billing_cycle;
        return $this->custom_price ?? ($this->plan?->price($cycle) ?? 0.0);
    }

    /** A plan limit, e.g. max_users. Null = no limit. */
    public function limit(string $key): ?int
    {
        $v = $this->plan?->{$key};
        return $v === null ? null : (int) $v;
    }

    public function hasFeature(string $feature): bool
    {
        return ! $this->plan || $this->plan->includes($feature);
    }

    public function whiteLabel(): bool
    {
        return (bool) $this->plan?->white_label;
    }

    /** Extends the paid period from today or from the current end, whichever is later. */
    public function extend(string $cycle, int $count = 1): Carbon
    {
        $from = $this->subscription_ends_at && $this->subscription_ends_at->isFuture() ? $this->subscription_ends_at->copy() : now();
        $end = $cycle === 'yearly' ? $from->addYears($count) : $from->addMonths($count);
        $this->update(['subscription_ends_at' => $end, 'billing_cycle' => $cycle, 'status' => 'active']);
        return $end;
    }
}
