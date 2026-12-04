<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Setting;
use App\Services\LeadIntake;
use App\Support\Area;
use App\Support\Branding;
use App\Support\Money;
use App\Support\Theme;
use Illuminate\Http\Request;

/** Read-only listings API + enquiry endpoint for the broker's WordPress / Divi website (NOOR Property Connector). */
class SiteController extends Controller
{
    public function info(Request $request)
    {
        $key = $request->attributes->get('site_key');
        if ($request->filled('site_url') && filter_var($request->input('site_url'), FILTER_VALIDATE_URL)) {
            $key->update(['site_url' => rtrim($request->input('site_url'), '/')]);
        }
        $S = fn ($k, $d = null) => Setting::get($k, $d);
        $accent = Theme::ACCENTS[$S('accent_default') ?: 'orange'] ?? Theme::ACCENTS['orange'];
        return response()->json(['ok' => true,
            'business' => ['name' => $S('business_name'), 'short' => $S('business_short'), 'phone' => $S('business_phone'), 'whatsapp' => $S('business_whatsapp') ?: $S('business_phone'),
                'email' => $S('business_email'), 'address' => $S('business_address'), 'city' => $S('business_city'), 'rera' => $S('rera_number'),
                'lat' => $S('business_lat'), 'lng' => $S('business_lng'), 'tagline' => $S('site_tagline'), 'tagline_hi' => $S('site_tagline_hi'),
                'about' => $S('site_about'), 'about_hi' => $S('site_about_hi'),
                'social' => array_filter(['instagram' => $S('site_instagram'), 'facebook' => $S('site_facebook'), 'youtube' => $S('site_youtube')])],
            'branding' => ['logo' => Branding::logo(), 'accent' => $S('brand_accent_custom') ?: $accent['c'], 'accent_soft' => $accent['soft'],
                'font_body' => $S('brand_font_body', 'Plus Jakarta Sans'), 'font_head' => $S('brand_font_head') ?: $S('brand_font_body', 'Plus Jakarta Sans'), 'radius' => (int) ($S('brand_radius') ?? 16)],
            'settings' => ['show_prices' => (bool) $S('site_show_prices', true), 'default_locale' => $S('default_locale', 'en'), 'currency' => 'INR'],
            'types' => collect(Property::TYPES)->mapWithKeys(fn ($t) => [$t => __($t)]), 'units' => Area::units(),
            'sectors' => $this->sectorList(), 'counts' => ['public' => Property::public()->count(), 'available' => Property::public()->where('status', 'available')->count()],
            'purge_secret' => $key->purge_secret, 'crm_version' => \App\Support\Version::current(),
        ]);
    }

    private function sectorList(): array
    {
        return Property::public()->whereNotNull('sector')->selectRaw('sector, count(*) n')->groupBy('sector')->orderByDesc('n')->limit(100)->get()
            ->map(fn ($r) => ['name' => $r->sector, 'slug' => \Illuminate\Support\Str::slug($r->sector), 'count' => (int) $r->n])->all();
    }

    public function areas()
    {
        return response()->json(['ok' => true, 'areas' => $this->sectorList()]);
    }

    public function properties(Request $request)
    {
        $f = $request->validate(['type' => 'nullable|string|max:30', 'purpose' => 'nullable|in:sale,rent', 'sector' => 'nullable|string|max:100', 'q' => 'nullable|string|max:100',
            'min' => 'nullable|numeric', 'max' => 'nullable|numeric', 'bhk' => 'nullable|integer|min:1|max:20', 'featured' => 'nullable|boolean', 'status' => 'nullable|in:available,hold,sold,all',
            'sort' => 'nullable|in:newest,price_asc,price_desc,area_desc,featured', 'per_page' => 'nullable|integer|min:1|max:48', 'page' => 'nullable|integer|min:1', 'ids' => 'nullable|string|max:500']);
        $q = Property::public()->with('images')
            ->when(($f['status'] ?? 'available') !== 'all', fn ($w) => $w->where('status', $f['status'] ?? 'available'))
            ->when($f['type'] ?? null, fn ($w, $v) => $w->whereIn('type', explode(',', $v)))
            ->when($f['purpose'] ?? null, fn ($w, $v) => $w->where('purpose', $v))
            ->when($f['sector'] ?? null, fn ($w, $v) => $w->where(fn ($x) => $x->where('sector', $v)->orWhere('sector', str_replace('-', ' ', $v))))
            ->when($f['q'] ?? null, fn ($w, $v) => $w->where(fn ($x) => $x->where('title', 'like', "%$v%")->orWhere('title_hi', 'like', "%$v%")->orWhere('sector', 'like', "%$v%")->orWhere('code', $v)))
            ->when($f['min'] ?? null, fn ($w, $v) => $w->where('total_price', '>=', $v))
            ->when($f['max'] ?? null, fn ($w, $v) => $w->where('total_price', '<=', $v))
            ->when($f['bhk'] ?? null, fn ($w, $v) => $w->where('bedrooms', '>=', $v))
            ->when(! empty($f['featured']), fn ($w) => $w->where('featured', true))
            ->when($f['ids'] ?? null, fn ($w, $v) => $w->whereIn('code', array_map('trim', explode(',', $v))));
        match ($f['sort'] ?? 'featured') {
            'newest' => $q->latest(),
            'price_asc' => $q->orderByRaw('total_price is null')->orderBy('total_price'),
            'price_desc' => $q->orderByDesc('total_price'),
            'area_desc' => $q->orderByDesc('area'),
            default => $q->orderByDesc('featured')->latest(),
        };
        $page = $q->paginate($f['per_page'] ?? 12);
        return response()->json(['ok' => true, 'data' => collect($page->items())->map(fn ($p) => $this->card($p)),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()]]);
    }

    public function property(string $slug)
    {
        $p = Property::public()->with('images')->where('slug', $slug)->orWhere(fn ($w) => $w->public()->where('code', $slug))->firstOrFail();
        $p->increment('views');
        $showPrice = (bool) Setting::get('site_show_prices', true);
        $base = $p->rate && $p->area ? (float) $p->rate * (float) $p->area : null;
        $similar = Property::public()->with('images')->where('status', 'available')->where('id', '!=', $p->id)->where('type', $p->type)
            ->orderByRaw('sector = ? desc', [$p->sector])->limit(3)->get();
        return response()->json(['ok' => true, 'data' => $this->card($p) + [
            'description' => $p->displayDescription(), 'description_en' => $p->description, 'description_hi' => $p->description_hi,
            'images' => $p->images->map(fn ($i) => ['url' => asset('storage/'.$i->path), 'thumb' => $i->thumb_path ? asset('storage/'.$i->thumb_path) : asset('storage/'.$i->path), 'alt' => $i->alt ?: $p->title])->values(),
            'bathrooms' => $p->bathrooms, 'road_width' => $p->road_width, 'ownership' => $p->ownership, 'amenities' => $p->amenities ?? [], 'video_url' => $p->video_url,
            'address' => $p->hide_address ? null : $p->address, 'lat' => $p->hide_address ? null : $p->lat, 'lng' => $p->hide_address ? null : $p->lng,
            'price_breakdown' => $showPrice && $base ? ['rate' => (float) $p->rate, 'area' => (float) $p->area, 'unit' => Area::label($p->area_unit), 'base' => round($base, 2),
                'plc_pct' => (float) $p->plc_pct, 'plc' => round($base * (float) $p->plc_pct / 100, 2), 'extra' => (float) $p->extra_charges, 'total' => (float) $p->total_price] : null,
            'seo' => ['title' => $p->seo_approved && $p->seo_title ? $p->seo_title : $p->displayTitle().' | '.Setting::get('business_name'),
                'description' => $p->seo_approved && $p->seo_description ? $p->seo_description : \Illuminate\Support\Str::limit(strip_tags((string) $p->displayDescription()), 155)],
            'similar' => $similar->map(fn ($s) => $this->card($s))->values(),
        ]]);
    }

    private function card(Property $p): array
    {
        $showPrice = (bool) Setting::get('site_show_prices', true);
        return ['id' => $p->id, 'code' => $p->code, 'slug' => $p->slug, 'title' => $p->displayTitle(), 'title_en' => $p->title, 'title_hi' => $p->title_hi,
            'type' => $p->type, 'type_label' => __($p->type), 'purpose' => $p->purpose, 'status' => $p->status, 'featured' => (bool) $p->featured,
            'city' => $p->city, 'sector' => $p->sector, 'area' => $p->area ? (float) $p->area : null, 'area_unit' => $p->area_unit, 'area_label' => $p->areaLabel(),
            'bedrooms' => $p->bedrooms, 'facing' => $p->facing, 'corner' => (bool) $p->corner, 'park_facing' => (bool) $p->park_facing,
            'price' => $showPrice && $p->total_price ? (float) $p->total_price : null, 'price_label' => $showPrice && $p->total_price ? Money::short((float) $p->total_price) : __('Price on request'),
            'rate' => $showPrice && $p->rate ? (float) $p->rate : null, 'rate_label' => $showPrice && $p->rate ? Money::inr((float) $p->rate).'/'.Area::label($p->area_unit) : null,
            'image' => $p->coverUrl(), 'updated_at' => $p->updated_at?->toIso8601String()];
    }

    public function enquiry(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:100', 'phone' => 'required|string|min:10|max:15', 'email' => 'nullable|email|max:190',
            'message' => 'nullable|string|max:1000', 'property' => 'nullable|string|max:120', 'consent' => 'nullable|boolean', 'want_visit' => 'nullable|boolean',
            'page_url' => 'nullable|url|max:500', 'campaign' => 'nullable|string|max:120']);
        $property = ! empty($d['property']) ? Property::where('slug', $d['property'])->orWhere('code', $d['property'])->first() : null;
        $lead = app(LeadIntake::class)->website($d, $property, 'WordPress');
        return response()->json(['ok' => true, 'message' => __('Thank you! We will call you shortly.'), 'lead' => $lead->id]);
    }
}
