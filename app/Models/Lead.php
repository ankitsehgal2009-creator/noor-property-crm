<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use BelongsToTenant;
    public const STAGES = ['new', 'contacted', 'visit', 'negotiation', 'won', 'lost'];
    public const SOURCES = ['walk_in', 'phone', 'whatsapp', 'website', 'meta_ad', 'instagram', 'facebook', 'portal', 'referral', 'partner'];
    public const TEMPS = ['hot', 'warm', 'cold'];

    protected $fillable = [
        'name', 'phone', 'alt_phone', 'email', 'source', 'purpose', 'property_type', 'preferred_sectors', 'budget_min', 'budget_max',
        'area_min', 'area_max', 'area_unit', 'stage', 'temperature', 'score', 'assigned_to', 'partner_id', 'property_id', 'campaign',
        'whatsapp_opt_in', 'opt_in_source', 'opt_in_at', 'last_contacted_at', 'next_follow_up', 'lost_reason', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['whatsapp_opt_in' => 'boolean', 'opt_in_at' => 'datetime', 'last_contacted_at' => 'datetime', 'next_follow_up' => 'date'];
    }

    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        return $digits;
    }

    public function waPhone(): string
    {
        $p = static::normalizePhone($this->phone);
        return strlen($p) === 10 ? '91'.$p : $p;
    }

    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function property() { return $this->belongsTo(Property::class); }
    public function activities() { return $this->hasMany(LeadActivity::class)->latest(); }
    public function tasks() { return $this->hasMany(Task::class); }
    public function visits() { return $this->hasMany(SiteVisit::class); }
    public function messages() { return $this->hasMany(WhatsappMessage::class); }

    public function scopeOpen($q) { return $q->whereNotIn('stage', ['won', 'lost']); }

    public function scopeVisibleTo($q, User $user)
    {
        if ($user->canSeeAllLeads()) {
            return $q;
        }
        if ($user->isPartner()) {
            return $q->where('partner_id', $user->id);
        }
        return $q->where('assigned_to', $user->id);
    }

    /** Properties that fit this buyer: type, budget (±10%), sector and area. */
    public function matchingProperties()
    {
        return Property::query()->where('status', 'available')
            ->when($this->property_type, fn ($q) => $q->where('type', $this->property_type))
            ->when($this->purpose === 'rent', fn ($q) => $q->where('purpose', 'rent'), fn ($q) => $q->where('purpose', 'sale'))
            ->when($this->budget_max, fn ($q) => $q->where(fn ($w) => $w->whereNull('total_price')->orWhere('total_price', '<=', $this->budget_max * 1.1)))
            ->when($this->budget_min, fn ($q) => $q->where(fn ($w) => $w->whereNull('total_price')->orWhere('total_price', '>=', $this->budget_min * 0.9)))
            ->when($this->area_min, fn ($q) => $q->where(fn ($w) => $w->whereNull('area')->orWhere('area', '>=', $this->area_min * 0.95)))
            ->when($this->area_max, fn ($q) => $q->where(fn ($w) => $w->whereNull('area')->orWhere('area', '<=', $this->area_max * 1.05)))
            ->when($this->preferred_sectors, function ($q) {
                $sectors = array_filter(array_map('trim', explode(',', $this->preferred_sectors)));
                if ($sectors) {
                    $q->whereIn('sector', $sectors);
                }
            });
    }

    public function budgetLabel(): string
    {
        $f = fn ($v) => \App\Support\Money::short($v);
        if ($this->budget_min && $this->budget_max) {
            return $f($this->budget_min).' – '.$f($this->budget_max);
        }
        if ($this->budget_max) {
            return __('up to').' '.$f($this->budget_max);
        }
        return $this->budget_min ? __('from').' '.$f($this->budget_min) : '—';
    }
}
