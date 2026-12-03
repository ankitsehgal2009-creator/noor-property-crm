<?php

namespace App\Http\Controllers;

use App\Models\RateRule;
use App\Support\Area;
use Illuminate\Http\Request;

class CalculatorController extends Controller
{
    public function index(Request $request)
    {
        $units = Area::units();
        // Price
        $rate = (float) $request->query('rate', 0);
        $area = (float) $request->query('area', 0);
        $plc = (float) $request->query('plc', 0);
        $extra = (float) $request->query('extra', 0);
        $base = $rate * $area;
        $total = $base + $base * $plc / 100 + $extra;

        // Stamp duty & registration from the editable rate table
        $place = $request->query('place');
        $category = $request->query('category', 'male');
        $deedValue = (float) $request->query('value', $total ?: 0);
        $circleRule = $place ? RateRule::where('kind', 'circle')->where('area_name', $place)->first() : null;
        $circleValue = $circleRule && $area ? (float) $circleRule->value * Area::convert($area, $request->query('unit', 'sqyd'), $circleRule->unit ?: 'sqyd') : 0;
        $taxable = max($deedValue, $circleValue);
        $stampRule = RateRule::where('kind', 'stamp')->where(fn ($q) => $q->where('area_name', $place)->orWhere('area_name', 'Default'))
            ->where(fn ($q) => $q->where('buyer_category', $category)->orWhere('buyer_category', 'any'))->orderByRaw("area_name = 'Default'")->first();
        $regRule = RateRule::where('kind', 'registration')->where(fn ($q) => $q->where('area_name', $place)->orWhere('area_name', 'Default'))->orderByRaw("area_name = 'Default'")->first();
        $stamp = $stampRule ? $taxable * (float) $stampRule->value / 100 + (float) $stampRule->fixed_fee : 0;
        $reg = $regRule ? $taxable * (float) $regRule->value / 100 + (float) $regRule->fixed_fee : 0;

        // Area converter
        $conv = $request->filled('conv_value') ? Area::table((float) $request->query('conv_value'), $request->query('conv_unit', 'sqyd')) : [];

        return view('calculators', compact('units', 'rate', 'area', 'plc', 'extra', 'base', 'total', 'place', 'category', 'deedValue', 'circleValue', 'taxable', 'stamp', 'reg', 'stampRule', 'regRule', 'circleRule', 'conv') + [
            'title' => __('Calculators'), 'active' => 'calculators',
            'places' => RateRule::where('area_name', '!=', 'Default')->distinct()->orderBy('area_name')->pluck('area_name'),
        ]);
    }
}
