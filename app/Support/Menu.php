<?php

namespace App\Support;

use App\Models\User;

class Menu
{
    public const ICONS = [
        'dashboard' => 'M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z',
        'leads' => 'M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'tasks' => 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9',
        'inventory' => 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1M10 21v-4h4v4',
        'visits' => 'M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
        'contacts' => 'M3 8h18v12H3zM8 8V5h8v3M8 13h8',
        'deals' => 'M3 7h18v13H3zM3 7l3-4h12l3 4M16 14h2',
        'whatsapp' => 'M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-5.4A8 8 0 1 1 21 12z',
        'campaigns' => 'M3 11v3l12 5V6L3 11zM15 8.5a4 4 0 0 1 0 7M7 14v5',
        'marketing' => 'M4 4h16v12H4zM8 20h8M12 16v4M7 12l3-3 3 3 4-4',
        'automations' => 'M13 2L4 14h7l-1 8 9-12h-7z',
        'partners' => 'M8 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a6 6 0 0 1 12 0v1M16 3.1a4 4 0 0 1 0 7.8M22 21v-1a6 6 0 0 0-4-5.6',
        'calculators' => 'M5 3h14v18H5zM8 7h8M8 12h2M12 12h2M8 16h2M12 16h2M16 12v4',
        'reports' => 'M4 20V10M10 20V4M16 20v-8M22 20H2',
        'owner' => 'M2 20h20M5 20V9l4 3 3-6 3 6 4-3v11',
        'assistant' => 'M12 3l1.8 4.6L18 9l-4.2 1.4L12 15l-1.8-4.6L6 9l4.2-1.4zM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z',
        'settings' => 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M14 4v4M8 10v4M16 16v4',
        'admin' => 'M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6z',
        'docs' => 'M14 2H6v20h12V6zM14 2v4h4M9 13h6M9 17h6',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-3.5-3.5',
        'plus' => 'M12 5v14M5 12h14',
        'phone' => 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z',
        'more' => 'M5 12h.01M12 12h.01M19 12h.01',
        'logout' => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
        'sun' => 'M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10zM12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4',
        'moon' => 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z',
        'home' => 'M3 11l9-8 9 8M5 10v10h14V10',
        'share' => 'M4 12v8h16v-8M16 6l-4-4-4 4M12 2v14',
        'trash' => 'M3 6h18M8 6V4h8v2M6 6l1 15h10l1-15',
        'edit' => 'M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4z',
        'check' => 'M5 12l5 5L20 7',
        'upload' => 'M12 16V4M7 9l5-5 5 5M4 20h16',
        'download' => 'M12 4v12M7 11l5 5 5-5M4 20h16',
        'external' => 'M14 3h7v7M10 14L21 3M21 14v7H3V3h7',
        'capture' => 'M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3M8 12h8M12 8v8',
        'platform' => 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1M9 17h6',
        'billing' => 'M3 7h18v10H3zM3 11h18M7 15h3',
        'plans' => 'M4 5h16v4H4zM4 11h10v4H4zM4 17h6v2H4z',
        'globe' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3z',
        'brush' => 'M14 4l6 6-8 8H6v-6l8-8zM4 20h4',
        'chev' => 'M9 6l6 6-6 6',
    ];

    /** [group, key, label, route, icon, roles allowed (null = all except partner), feature flag] */
    public static function items(?User $u): array
    {
        $all = [
            ['work', 'dashboard', 'Dashboard', 'dashboard', 'dashboard', null],
            ['work', 'leads', 'All leads', 'leads.index', 'leads', ['super_admin', 'owner', 'staff', 'telecaller', 'partner']],
            ['work', 'tasks', 'Follow-ups & to-do', 'tasks.index', 'tasks', null],
            ['work', 'inventory', 'Inventory', 'properties.index', 'inventory', null],
            ['work', 'visits', 'Site visits', 'visits.index', 'visits', null],
            ['work', 'contacts', 'Owners & brokers', 'contacts.index', 'contacts', null],
            ['work', 'deals', 'Clients & payments', 'deals.index', 'deals', ['super_admin', 'owner', 'staff']],
            ['grow', 'whatsapp', 'WhatsApp inbox', 'whatsapp.index', 'whatsapp', null, 'whatsapp'],
            ['grow', 'campaigns', 'Ads & campaigns', 'campaigns.index', 'campaigns', ['super_admin', 'owner', 'staff'], 'ads'],
            ['grow', 'marketing', 'Marketing studio', 'marketing.index', 'marketing', ['super_admin', 'owner', 'staff'], 'marketing'],
            ['grow', 'capture', 'Captured properties', 'capture.index', 'capture', ['super_admin', 'owner', 'staff'], 'capture'],
            ['grow', 'automations', 'Automations', 'automations.index', 'automations', ['super_admin', 'owner'], 'automations'],
            ['grow', 'website', 'Website (WordPress)', 'website.index', 'globe', ['super_admin', 'owner'], 'wordpress'],
            ['grow', 'partners', 'Channel partners', 'partners.index', 'partners', ['super_admin', 'owner'], 'partners'],
            ['tools', 'assistant', 'AI assistant', 'assistant.index', 'assistant', null, 'ai'],
            ['tools', 'calculators', 'Calculators', 'calculators.index', 'calculators', null],
            ['tools', 'reports', 'Reports', 'reports.index', 'reports', ['super_admin', 'owner'], 'reports'],
            ['tools', 'owner', "Owner's view", 'owner.index', 'owner', ['super_admin', 'owner'], 'reports'],
            ['tools', 'branding', 'Branding & look', 'branding.index', 'brush', ['super_admin', 'owner']],
            ['tools', 'settings', 'Settings', 'settings.index', 'settings', ['super_admin', 'owner']],
            ['tools', 'billing', 'Billing & plan', 'billing.index', 'billing', ['owner']],
        ];
        $platform = [
            ['platform', 'platform', 'Platform overview', 'platform.overview', 'platform'],
            ['platform', 'brokers', 'Brokers', 'platform.tenants', 'contacts'],
            ['platform', 'plans', 'Plans', 'platform.plans', 'plans'],
            ['platform', 'payments', 'Payments', 'platform.payments', 'billing'],
            ['platform', 'platform_branding', 'Platform branding', 'branding.index', 'brush'],
            ['platform', 'platform_settings', 'Platform settings', 'platform.settings', 'settings'],
            ['platform', 'admin', 'Admin portal', 'admin.index', 'admin'],
        ];
        $inTenant = \App\Support\Tenancy::current() !== null;
        if ($u && $u->isSuperAdmin()) {
            $all = $inTenant ? array_values(array_filter($all, fn ($i) => $i[1] !== 'branding')) : [];
            foreach ($platform as $p) {
                if ($inTenant && $p[1] === 'platform_branding') {
                    $p = ['platform', 'branding', 'Branding & look', 'branding.index', 'brush'];
                }
                $all[] = $p + [5 => ['super_admin']];
            }
        }
        $out = [];
        foreach ($all as $i) {
            $roles = $i[5] ?? ['super_admin', 'owner', 'staff', 'telecaller'];
            if (! $u || ! in_array($u->role, $roles, true)) {
                continue;
            }
            if (isset($i[6]) && ! Feature::on($i[6])) {
                continue;
            }
            $out[] = ['group' => $i[0], 'key' => $i[1], 'label' => $i[2], 'route' => $i[3], 'icon' => $i[4]];
        }
        return $out;
    }
}
