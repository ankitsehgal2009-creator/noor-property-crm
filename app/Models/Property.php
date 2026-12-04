<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Area;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Property extends Model
{
    use BelongsToTenant;
    public const TYPES = ['plot', 'flat', 'floor', 'house', 'villa', 'commercial', 'booth', 'shop', 'land'];
    public const STATUSES = ['available', 'hold', 'sold', 'rented', 'draft'];

    protected $fillable = [
        'title', 'title_hi', 'purpose', 'type', 'city', 'sector', 'address', 'lat', 'lng', 'area', 'area_unit', 'rate',
        'plc_pct', 'extra_charges', 'bedrooms', 'bathrooms', 'facing', 'road_width', 'corner', 'park_facing', 'ownership',
        'description', 'description_hi', 'amenities', 'video_url', 'status', 'is_public', 'featured', 'hide_address',
        'own_inventory', 'contact_id', 'seo_title', 'seo_description', 'seo_approved',
    ];

    protected function casts(): array
    {
        return ['amenities' => 'array', 'corner' => 'boolean', 'park_facing' => 'boolean', 'is_public' => 'boolean',
            'featured' => 'boolean', 'hide_address' => 'boolean', 'own_inventory' => 'boolean', 'seo_approved' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Property $p) {
            $p->code ??= 'NP'.str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
            $p->slug ??= Str::slug($p->title).'-'.Str::lower(Str::random(5));
        });
        static::saving(function (Property $p) {
            $p->total_price = static::computeTotal($p->rate, $p->area, $p->plc_pct, $p->extra_charges);
        });
        static::saved(fn (Property $p) => app(\App\Services\SitePurger::class)->queue($p->slug));
        static::deleted(fn (Property $p) => app(\App\Services\SitePurger::class)->queue($p->slug));
        static::updated(function (Property $p) {
            if ($p->wasChanged('rate') || $p->wasChanged('total_price')) {
                PropertyPriceHistory::create(['property_id' => $p->id, 'rate' => $p->rate, 'total_price' => $p->total_price]);
            }
        });
    }

    public static function computeTotal($rate, $area, $plcPct = 0, $extra = 0): ?float
    {
        if (! $rate || ! $area) {
            return null;
        }
        $base = (float) $rate * (float) $area;
        return round($base + $base * ((float) $plcPct / 100) + (float) $extra, 2);
    }

    public function images() { return $this->hasMany(PropertyImage::class)->orderBy('sort'); }
    public function contact() { return $this->belongsTo(Contact::class); }
    public function leads() { return $this->hasMany(Lead::class); }
    public function priceHistory() { return $this->hasMany(PropertyPriceHistory::class); }

    public function coverUrl(): ?string
    {
        $img = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();
        return $img ? asset('storage/'.$img->path) : null;
    }

    public function displayTitle(): string
    {
        return app()->getLocale() === 'hi' && $this->title_hi ? $this->title_hi : $this->title;
    }

    public function displayDescription(): ?string
    {
        return app()->getLocale() === 'hi' && $this->description_hi ? $this->description_hi : $this->description;
    }

    public function areaLabel(): string
    {
        return $this->area ? rtrim(rtrim(number_format((float) $this->area, 2), '0'), '.').' '.Area::label($this->area_unit) : '';
    }

    public function scopePublic($q) { return $q->where('is_public', true)->whereIn('status', ['available', 'hold', 'sold']); }

    /** Buyers whose requirement fits this property. */
    public function matchingLeads()
    {
        return Lead::query()->open()
            ->where(fn ($q) => $q->whereNull('property_type')->orWhere('property_type', $this->type))
            ->when($this->total_price, fn ($q) => $q
                ->where(fn ($w) => $w->whereNull('budget_max')->orWhere('budget_max', '>=', $this->total_price * 0.9))
                ->where(fn ($w) => $w->whereNull('budget_min')->orWhere('budget_min', '<=', $this->total_price * 1.1)))
            ->when($this->sector, fn ($q) => $q->where(fn ($w) => $w->whereNull('preferred_sectors')->orWhere('preferred_sectors', '')
                ->orWhere('preferred_sectors', 'like', '%'.$this->sector.'%')));
    }
}
