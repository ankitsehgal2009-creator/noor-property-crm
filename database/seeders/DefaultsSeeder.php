<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\Setting;
use App\Models\WhatsappTemplate;
use Illuminate\Database\Seeder;

/** Safe defaults: message templates in English and Hindi, starter automation rules, theme settings. */
class DefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = ['theme_default' => 'frosted', 'nav_style_default' => 'dock', 'theme_user_choice' => true, 'accent_user_choice' => true,
            'watermark_enabled' => true, 'watermark_position' => 'bottom_right', 'watermark_opacity' => 60, 'watermark_size' => 22,
            'seo_auto' => true, 'seo_require_approval' => true, 'site_show_prices' => true, 'wa_mode' => 'link', 'wa_require_opt_in' => true,
            'ai_monthly_token_limit' => 2000000, 'ai_fallback' => true, 'ads_daily_cap' => 2000, 'posts_need_approval' => true,
            'payment_reminder_days' => 3, 'digest_email' => true, 'digest_time' => '08:00', 'default_commission_pct' => 1, 'share_link_days' => 30];
        foreach ($defaults as $k => $v) {
            if (Setting::get($k) === null) {
                Setting::put($k, $v);
            }
        }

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
