<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Theme;

class PwaController extends Controller
{
    public function manifest()
    {
        $logo = Setting::get('logo');
        return response()->json([
            'name' => Setting::get('business_name', 'NOOR Property').' CRM',
            'short_name' => Setting::get('business_short', 'NOOR CRM'),
            'start_url' => '/app',
            'display' => 'standalone',
            'background_color' => '#E4DDD3',
            'theme_color' => Theme::ACCENTS[Setting::get('accent_default', 'orange')]['c'] ?? '#C2560E',
            'icons' => [
                ['src' => $logo ? asset('storage/'.$logo) : asset('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
