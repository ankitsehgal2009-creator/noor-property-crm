<?php

namespace App\Support;

/** Turns the text a portal shows ("₹1.25 Cr", "200 sq yd", "3 BHK Independent Floor") into numbers the CRM can match on. */
class CaptureParser
{
    public static function price(?string $text): ?float
    {
        $t = strtolower(str_replace([',', ' '], ['', ''], (string) $text));
        if ($t === '' || preg_match('/\/sq|persq|emi/', $t)) {
            return null;
        }
        if (! preg_match('/(\d+(?:\.\d+)?)(crores?|crs?|cr|lakhs?|lacs?|lac|l|k|thousand)?/', $t, $m)) {
            return null;
        }
        $n = (float) $m[1];
        $mult = match (true) {
            str_starts_with($m[2] ?? '', 'c') => 10000000,
            str_starts_with($m[2] ?? '', 'l') => 100000,
            in_array($m[2] ?? '', ['k', 'thousand'], true) => 1000,
            default => 1,
        };
        $v = $n * $mult;
        return $v >= 1000 ? round($v, 2) : null;
    }

    /** @return array{0: ?float, 1: ?string} area and NOOR unit key */
    public static function area(?string $text): array
    {
        $t = strtolower((string) $text);
        if (! preg_match('/(\d[\d,]*(?:\.\d+)?)\s*(sq\.?\s*ft\.?|sqft|square\s*feet|sq\.?\s*yards?|sq\.?\s*yd\.?|sqyd|gaj|sq\.?\s*m(?:eters?|tr)?\.?|sqm|acres?|marlas?|kanals?|bighas?)/', $t, $m)) {
            return [null, null];
        }
        $n = (float) str_replace(',', '', $m[1]);
        $u = preg_replace('/[\s.]/', '', $m[2]);
        $unit = match (true) {
            str_contains($u, 'ft') || str_contains($u, 'feet') => 'sqft',
            str_contains($u, 'yd') || str_contains($u, 'yard') => 'sqyd',
            $u === 'gaj' => 'gaj',
            str_starts_with($u, 'sqm') => 'sqm',
            str_starts_with($u, 'acre') => 'acre',
            str_starts_with($u, 'marla') => 'marla',
            str_starts_with($u, 'kanal') => 'kanal',
            str_starts_with($u, 'bigha') => 'bigha',
            default => null,
        };
        return $n > 0 && $unit ? [$n, $unit] : [null, null];
    }

    public static function type(string $text): ?string
    {
        $t = strtolower($text);
        foreach ([
            'booth' => '/\bbooth\b/', 'shop' => '/\bshop|showroom\b/', 'commercial' => '/\bsco\b|office|commercial|warehouse|godown|retail/',
            'floor' => '/independent floor|builder floor|\bfloor\b/', 'villa' => '/\bvilla\b/', 'house' => '/house|kothi|bungalow|duplex|independent home/',
            'flat' => '/flat|apartment|\bbhk\b|penthouse|studio/', 'land' => '/agricultural|farm ?land|\bland\b/', 'plot' => '/\bplot|residential land/',
        ] as $type => $re) {
            if (preg_match($re, $t)) {
                return $type;
            }
        }
        return null;
    }

    public static function purpose(string $text, string $url = ''): string
    {
        return preg_match('/\bfor rent\b|\brent(?:al)?\b|\/rent|per month|\/month|pg\b/i', $text.' '.$url) ? 'rent' : 'sale';
    }

    public static function sector(string $text): ?string
    {
        if (preg_match('/\bsec(?:tor)?\.?\s*-?\s*(\d{1,3}[a-d]?)\b/i', $text, $m)) {
            return 'Sector '.strtoupper($m[1]);
        }
        return null;
    }

    /** Normalises one item from the extension into captured_listings columns. */
    public static function item(array $i, string $portal): array
    {
        $title = trim((string) ($i['title'] ?? ''));
        $text = $title.' '.($i['location'] ?? '').' '.($i['description'] ?? '');
        [$area, $unit] = static::area($i['area_text'] ?? '');
        $price = static::price($i['price_text'] ?? '');
        $phones = array_values(array_unique(array_filter(array_map(fn ($p) => substr(preg_replace('/[^\d+]/', '', (string) $p), 0, 16), (array) ($i['phones'] ?? [])))));
        $extra = array_slice(array_filter((array) ($i['extra'] ?? []), fn ($v, $k) => is_scalar($v) && is_string($k), ARRAY_FILTER_USE_BOTH), 0, 12, true);
        $cut = fn ($v, $n) => ($v = trim((string) $v)) === '' ? null : mb_substr($v, 0, $n);

        return [
            'portal' => $cut($i['portal'] ?? $portal, 80),
            'title' => $cut($title, 250),
            'price_text' => $cut($i['price_text'] ?? '', 80),
            'price' => $price,
            'bhk' => $cut(preg_replace('/\D/', '', (string) ($i['bhk'] ?? '')), 10),
            'area_text' => $cut($i['area_text'] ?? '', 80),
            'area' => $area,
            'area_unit' => $unit,
            'rate' => $price && $area ? round($price / $area, 2) : null,
            'property_type' => static::type($title.' '.($i['description'] ?? '')),
            'purpose' => static::purpose($title.' '.($i['price_text'] ?? ''), (string) ($i['url'] ?? '')),
            'location' => $cut(trim(($i['location'] ?? '') ?: trim(($i['locality'] ?? '').' '.($i['city'] ?? ''))), 250),
            'sector' => static::sector($text),
            'possession' => $cut($i['possession'] ?? '', 80),
            'posted_by' => $cut($i['posted_by'] ?? '', 120),
            'contact_name' => $cut($i['contact_name'] ?? '', 120),
            'phones' => $phones ? array_slice($phones, 0, 3) : null,
            'image' => preg_match('#^https?://#i', (string) ($i['image'] ?? '')) ? $cut($i['image'], 1000) : null,
            'description' => $cut($i['description'] ?? '', 1000),
            'extra' => $extra ?: null,
        ];
    }
}
