<?php

namespace App\Support;

use App\Models\Setting;

/** Modules a broker can use: included in their plan, and not switched off by the super admin or owner. */
class Feature
{
    public const ALL = [
        'whatsapp' => 'WhatsApp inbox and campaigns', 'ads' => 'Meta ads (Instagram and Facebook)', 'marketing' => 'Marketing studio and auto-post',
        'partners' => 'Channel partners', 'ai' => 'AI features', 'mcp' => 'MCP connection for Claude / ChatGPT / Gemini',
        'public_site' => 'Public website', 'wordpress' => 'WordPress / Divi website connector', 'competitors' => 'Competitor tracker',
        'capture' => 'Property Capture (Chrome extension)', 'automations' => 'Automations', 'documents' => 'Documents & approvals', 'reports' => 'Reports & owner’s view',
    ];

    public static function on(string $key): bool
    {
        $tenant = Tenancy::current();
        if ($tenant && ! $tenant->hasFeature($key)) {
            return false;
        }
        return ! in_array($key, (array) Setting::get('features_off', []), true);
    }

    /** In the plan, whatever the switch says (used to show "upgrade" hints). */
    public static function inPlan(string $key): bool
    {
        $tenant = Tenancy::current();
        return ! $tenant || $tenant->hasFeature($key);
    }
}
