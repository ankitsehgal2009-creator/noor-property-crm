<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Land and built-up area units used around Chandigarh / Mohali. Conversions are in square feet
 * and can be changed from Admin → Calculators (marla and bigha differ by region).
 */
class Area
{
    public const DEFAULTS = [
        'sqft' => 1,
        'sqyd' => 9,
        'gaj' => 9,
        'sqm' => 10.7639,
        'marla' => 272.25,
        'kanal' => 5445,
        'bigha' => 9070,
        'acre' => 43560,
    ];

    public static function units(): array
    {
        $custom = Setting::get('area_units', []);
        return array_merge(static::DEFAULTS, is_array($custom) ? array_filter($custom, 'is_numeric') : []);
    }

    public static function label(string $unit): string
    {
        return [
            'sqft' => __('sq ft'), 'sqyd' => __('sq yd'), 'gaj' => __('gaj'), 'sqm' => __('sq m'),
            'marla' => __('marla'), 'kanal' => __('kanal'), 'bigha' => __('bigha'), 'acre' => __('acre'),
        ][$unit] ?? $unit;
    }

    public static function convert(float $value, string $from, string $to): float
    {
        $u = static::units();
        if (! isset($u[$from], $u[$to])) {
            return $value;
        }
        return $value * $u[$from] / $u[$to];
    }

    /** Every unit for one value, for the converter table. */
    public static function table(float $value, string $from): array
    {
        $out = [];
        foreach (array_keys(static::units()) as $unit) {
            $out[$unit] = round(static::convert($value, $from, $unit), 4);
        }
        return $out;
    }
}
