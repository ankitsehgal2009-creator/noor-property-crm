<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Support\Tenancy;
use Illuminate\Support\Str;

/** Creates a broker account: the tenant, its owner login, and starter templates, rules and settings. */
class TenantProvisioner
{
    /** @return array{0: Tenant, 1: User, 2: ?string} tenant, owner, generated password (if one was made) */
    public function create(array $d): array
    {
        $plan = isset($d['plan_id']) ? Plan::find($d['plan_id']) : Plan::where('slug', Setting::platform('platform_trial_plan', 'pro'))->first();
        $trialDays = array_key_exists('trial_days', $d) ? (int) $d['trial_days'] : (int) ($plan?->trial_days ?? 14);
        $tenant = Tenant::create([
            'name' => $d['business_name'], 'slug' => $d['slug'] ?? null, 'owner_name' => $d['owner_name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null,
            'city' => $d['city'] ?? null, 'plan_id' => $plan?->id, 'billing_cycle' => $d['billing_cycle'] ?? 'monthly', 'status' => 'active',
            'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays)->endOfDay() : null,
            'subscription_ends_at' => $d['subscription_ends_at'] ?? null, 'domain' => $d['domain'] ?? null, 'notes' => $d['notes'] ?? null,
        ]);
        $password = $d['password'] ?? null;
        $generated = null;
        if (! $password) {
            $password = $generated = Str::password(10, symbols: false);
        }
        $owner = Tenancy::run($tenant, function () use ($tenant, $d, $password) {
            $owner = User::create(['tenant_id' => $tenant->id, 'name' => $d['owner_name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null,
                'password' => $password, 'role' => 'owner', 'locale' => $d['locale'] ?? 'en']);
            Setting::putMany(array_filter(['business_name' => $d['business_name'], 'business_city' => $d['city'] ?? null, 'business_phone' => $d['phone'] ?? null,
                'business_whatsapp' => $d['phone'] ?? null, 'business_email' => $d['email'], 'webhook_verify_token' => Str::random(32)]));
            $this->defaults();
            return $owner;
        });
        return [$tenant, $owner, $generated];
    }

    /** Message templates in English and Hindi and starter automation rules for the current broker. Safe to run twice. */
    public function defaults(): void
    {
        $templates = [
            ['welcome', 'en', 'utility', 'Hello {name}, thank you for contacting {broker}. I will share suitable properties with you shortly.'],
            ['welcome_hi', 'hi', 'utility', 'नमस्ते {name}, {broker} से संपर्क करने के लिए धन्यवाद। मैं जल्द ही आपको उपयुक्त प्रॉपर्टी भेजूँगा।'],
            ['follow_up', 'en', 'marketing', 'Hello {name}, just following up on your property search. Shall I book a site visit this week?'],
            ['follow_up_hinglish', 'hi', 'marketing', 'Namaste {name} ji, aapki property search ke baare mein follow-up kar raha hoon. Kya is hafte site visit rakh dein?'],
            ['property_details', 'en', 'marketing', 'Hello {name}, here are the details of {property}: {link}'],
            ['visit_confirm', 'en', 'utility', 'Hello {name}, your site visit is confirmed. Our team will call you before reaching. – {broker}'],
            ['visit_confirm_hi', 'hi', 'utility', 'नमस्ते {name}, आपकी साइट विज़िट कन्फ़र्म है। पहुँचने से पहले हमारी टीम आपको कॉल करेगी। – {broker}'],
            ['payment_reminder', 'en', 'utility', 'Hello {name}, a gentle reminder that your next payment is due soon. Please contact {broker} for details.'],
        ];
        foreach ($templates as [$name, $lang, $cat, $body]) {
            WhatsappTemplate::firstOrCreate(['name' => $name], ['language' => $lang, 'category' => $cat, 'body' => $body]);
        }

        if (AutomationRule::count() === 0) {
            $welcome = WhatsappTemplate::where('name', 'welcome')->value('id');
            AutomationRule::create(['name' => 'New lead: assign and plan follow-up', 'trigger' => 'lead_created', 'conditions' => [],
                'actions' => [['type' => 'assign_round_robin'], ['type' => 'create_task', 'in_hours' => 0, 'priority' => 'high']]]);
            AutomationRule::create(['name' => 'New lead from a Meta ad: WhatsApp welcome', 'trigger' => 'lead_created', 'conditions' => [['field' => 'source', 'op' => 'is', 'value' => 'meta_ad']],
                'actions' => [['type' => 'send_whatsapp', 'template_id' => $welcome]], 'active' => false]);
            AutomationRule::create(['name' => 'Lead not contacted for 2 days', 'trigger' => 'lead_stale', 'conditions' => [['field' => 'days', 'op' => 'gte', 'value' => '2']],
                'actions' => [['type' => 'create_task', 'title' => 'Overdue: call this lead today', 'priority' => 'high'], ['type' => 'notify_owner', 'message' => 'A lead has not been contacted for 2 days']]]);
            AutomationRule::create(['name' => 'Site visit booked', 'trigger' => 'visit_booked', 'conditions' => [], 'actions' => [['type' => 'set_temperature', 'value' => 'hot'], ['type' => 'notify_assignee', 'message' => 'Site visit booked']]]);
            AutomationRule::create(['name' => 'Property sold: tidy up', 'trigger' => 'property_sold', 'conditions' => [], 'actions' => [['type' => 'pause_ads']]]);
        }
    }
}
