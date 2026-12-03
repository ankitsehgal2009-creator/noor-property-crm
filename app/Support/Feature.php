<?php

namespace App\Support;

use App\Models\Setting;

/** Super Admin switches modules on or off for the broker (Admin portal → Features). */
class Feature
{
    public const ALL = [
        'whatsapp' => 'WhatsApp inbox and campaigns', 'ads' => 'Meta ads (Instagram and Facebook)', 'marketing' => 'Marketing studio and auto-post',
        'partners' => 'Channel partners', 'ai' => 'AI features', 'mcp' => 'MCP connection for Claude / ChatGPT / Gemini',
        'public_site' => 'Public website', 'competitors' => 'Competitor tracker', 'capture' => 'Property Capture (Chrome extension)',
    ];

    public static function on(string $key): bool
    {
        $off = (array) Setting::get('features_off', []);
        return ! in_array($key, $off, true);
    }
}
