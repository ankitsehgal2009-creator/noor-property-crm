<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Automatic SEO: titles, meta descriptions, alt text and RealEstateListing schema for each property.
 * AI-written descriptions wait for broker approval unless Admin turns approval off.
 */
class SeoService
{
    public function autoFill(Property $p): void
    {
        if (! Setting::get('seo_auto', true)) {
            return;
        }
        $changed = false;
        if (! $p->seo_title) {
            $p->seo_title = Str::limit(trim(ucfirst($p->type).' '.($p->purpose === 'rent' ? 'for rent' : 'for sale').' in '.($p->sector ? $p->sector.', ' : '').$p->city.($p->area ? ' – '.$p->areaLabel() : '')), 65, '');
            $changed = true;
        }
        if (! $p->seo_description) {
            $bits = array_filter([$p->areaLabel(), $p->corner ? 'corner' : null, $p->park_facing ? 'park facing' : null, $p->facing ? $p->facing.' facing' : null]);
            $p->seo_description = Str::limit(ucfirst($p->type).' in '.($p->sector ? $p->sector.', ' : '').$p->city.'. '.implode(', ', $bits).'. '
                .($p->rate ? 'Rate '.Money::inr($p->rate).' per '.\App\Support\Area::label($p->area_unit).'. ' : '').'Call or WhatsApp '.Setting::get('business_name', 'us').' to book a site visit.', 158);
            $changed = true;
        }
        foreach ($p->images as $i => $img) {
            if (! $img->alt) {
                $img->update(['alt' => $p->title.' – photo '.($i + 1)]);
            }
        }
        if ($changed) {
            $p->saveQuietly();
        }
    }

    public function aiDescription(Property $p, string $lang = 'en'): ?string
    {
        $facts = collect([
            'Type' => $p->type, 'Purpose' => $p->purpose, 'Location' => trim($p->sector.' '.$p->city), 'Area' => $p->areaLabel(),
            'Rate' => $p->rate ? Money::inr($p->rate).' per '.$p->area_unit : null, 'Facing' => $p->facing, 'Road width' => $p->road_width,
            'Corner' => $p->corner ? 'yes' : null, 'Park facing' => $p->park_facing ? 'yes' : null, 'Bedrooms' => $p->bedrooms,
            'Amenities' => $p->amenities ? implode(', ', $p->amenities) : null, 'Notes' => $p->description,
        ])->filter()->map(fn ($v, $k) => "$k: $v")->implode("\n");
        $language = $lang === 'hi' ? 'Hindi (Devanagari script, simple everyday words)' : 'English';
        $r = app(AiService::class)->ask('description', "Write a 90–120 word property listing description in {$language}. Use only these facts, no made-up details:\n{$facts}", 'You write clear, honest real-estate listings for Indian buyers.', 500);
        return $r['ok'] ? $r['text'] : null;
    }

    public function schema(Property $p): array
    {
        return array_filter([
            '@context' => 'https://schema.org', '@type' => 'RealEstateListing',
            'name' => $p->title, 'description' => $p->seo_description ?: Str::limit(strip_tags((string) $p->description), 200),
            'url' => route('public.property', $p->slug), 'datePosted' => $p->created_at?->toDateString(),
            'image' => $p->images->map(fn ($i) => $i->url())->values()->all(),
            'offers' => $p->total_price ? ['@type' => 'Offer', 'price' => (float) $p->total_price, 'priceCurrency' => 'INR',
                'availability' => $p->status === 'available' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut'] : null,
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => $p->city, 'addressRegion' => 'Punjab', 'addressCountry' => 'IN',
                'streetAddress' => $p->hide_address ? $p->sector : $p->address],
        ]);
    }
}
