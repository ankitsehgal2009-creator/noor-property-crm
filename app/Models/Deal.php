<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Deal extends Model
{
    use BelongsToTenant;
    public const STAGES = ['token', 'agreement', 'payments', 'registry', 'handover', 'closed', 'cancelled'];

    protected $fillable = ['lead_id', 'property_id', 'client_name', 'client_phone', 'deal_value', 'commission_pct', 'commission_amount',
        'commission_received', 'staff_id', 'staff_share_pct', 'partner_id', 'partner_share_pct', 'partner_paid', 'stage', 'token_date',
        'registry_date', 'notes'];

    protected function casts(): array { return ['token_date' => 'date', 'registry_date' => 'date', 'partner_paid' => 'boolean']; }

    protected static function booted(): void
    {
        static::saving(function (Deal $d) {
            if ($d->commission_pct !== null && $d->deal_value) {
                $d->commission_amount = round((float) $d->deal_value * (float) $d->commission_pct / 100, 2);
            }
        });
    }

    public function lead() { return $this->belongsTo(Lead::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function payments() { return $this->hasMany(Payment::class)->orderBy('due_date'); }
    public function documents() { return $this->hasMany(Document::class); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function staff() { return $this->belongsTo(User::class, 'staff_id'); }

    public function partnerPayable(): float
    {
        return $this->partner_share_pct ? round((float) $this->deal_value * (float) $this->partner_share_pct / 100, 2) : 0;
    }

    public function paidTotal(): float { return (float) $this->payments->whereNotNull('paid_date')->sum('amount'); }
    public function dueTotal(): float { return (float) $this->payments->whereNull('paid_date')->sum('amount'); }
}
