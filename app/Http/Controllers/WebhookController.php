<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\InboxNotification;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Setting;
use App\Models\WhatsappMessage;
use App\Services\AutomationEngine;
use App\Services\MetaAdsService;
use Illuminate\Http\Request;

/**
 * Meta webhooks: WhatsApp messages and delivery statuses, and Lead Ads (leadgen).
 * Every POST is checked against the app secret signature (X-Hub-Signature-256).
 */
class WebhookController extends Controller
{
    /** Finds the broker for a webhook: from the URL (/webhooks/whatsapp/{broker}) or by matching an id in the payload to a broker setting. */
    private function useTenant(?string $slug, string $key, ?string $value): void
    {
        if ($slug && ($t = \App\Models\Tenant::where('slug', $slug)->first())) {
            \App\Support\Tenancy::set($t);
            return;
        }
        if ($value) {
            $row = Setting::whereNotNull('tenant_id')->where('key', $key)->get()->first(fn ($r) => trim((string) json_decode((string) $r->value, true)) === (string) $value);
            if ($row) {
                \App\Support\Tenancy::set(\App\Models\Tenant::find($row->tenant_id));
            }
        }
    }

    public function verify(Request $request, ?string $tenant = null)
    {
        if ($tenant) {
            $this->useTenant($tenant, '', null);
        } elseif (($tok = (string) $request->query('hub_verify_token')) !== '') {
            $this->useTenant(null, 'webhook_verify_token', $tok);
        }
        if ($request->query('hub_mode') === 'subscribe' && hash_equals((string) Setting::get('webhook_verify_token', ''), (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }
        return response('Forbidden', 403);
    }

    private function signed(Request $request): bool
    {
        $secret = Setting::get('meta_app_secret') ?: Setting::get('wa_app_secret');
        if (! $secret) {
            return false;
        }
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        return hash_equals($expected, (string) $request->header('X-Hub-Signature-256'));
    }

    public function whatsapp(Request $request, ?string $tenant = null)
    {
        $this->useTenant($tenant, 'wa_phone_number_id', data_get($request->input('entry'), '0.changes.0.value.metadata.phone_number_id'));
        if (! $this->signed($request)) {
            return response('Invalid signature', 401);
        }
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $v = $change['value'] ?? [];
                foreach ($v['statuses'] ?? [] as $st) {
                    WhatsappMessage::where('wa_message_id', $st['id'] ?? '')->update(['status' => $st['status'] ?? 'sent',
                        'error' => isset($st['errors']) ? mb_substr(json_encode($st['errors']), 0, 250) : null]);
                }
                $names = collect($v['contacts'] ?? [])->mapWithKeys(fn ($c) => [$c['wa_id'] => $c['profile']['name'] ?? null]);
                foreach ($v['messages'] ?? [] as $m) {
                    $phone = $m['from'];
                    $body = $m['text']['body'] ?? $m['button']['text'] ?? $m['interactive']['button_reply']['title'] ?? ('['.($m['type'] ?? 'message').']');
                    $lead = Lead::where('phone', substr($phone, -10))->orWhere('phone', $phone)->first();
                    $isNew = false;
                    if (! $lead) {
                        $ref = $m['referral'] ?? null; // Click-to-WhatsApp ad referral
                        $lead = Lead::create(['name' => $names[$phone] ?? 'WhatsApp '.substr($phone, -4), 'phone' => Lead::normalizePhone($phone),
                            'source' => $ref ? 'meta_ad' : 'whatsapp', 'campaign' => $ref['headline'] ?? null, 'whatsapp_opt_in' => true,
                            'opt_in_source' => 'customer messaged on WhatsApp', 'opt_in_at' => now(), 'notes' => $body]);
                        $isNew = true;
                        if ($ref && ($c = Campaign::where('meta_ad_id', $ref['source_id'] ?? '')->first())) {
                            $c->increment('leads_count');
                        }
                    }
                    if (strtoupper(trim($body)) === 'STOP') {
                        $lead->update(['whatsapp_opt_in' => false]);
                    }
                    WhatsappMessage::create(['lead_id' => $lead->id, 'phone' => $phone, 'direction' => 'in', 'body' => $body, 'wa_message_id' => $m['id'] ?? null, 'status' => 'received']);
                    LeadActivity::create(['lead_id' => $lead->id, 'type' => 'whatsapp', 'body' => '← '.$body]);
                    if ($isNew) {
                        app(AutomationEngine::class)->fire('lead_created', $lead);
                    }
                    InboxNotification::send($lead->assigned_to ?? \App\Models\User::where('role', 'owner')->value('id'), __('WhatsApp from :name', ['name' => $lead->name]), mb_substr($body, 0, 120), route('whatsapp.thread', $phone));
                }
            }
        }
        return response()->json(['ok' => true]);
    }

    public function meta(Request $request, ?string $tenant = null)
    {
        $this->useTenant($tenant, 'meta_page_id', (string) data_get($request->input('entry'), '0.id'));
        if (! $this->signed($request)) {
            return response('Invalid signature', 401);
        }
        $meta = app(MetaAdsService::class);
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'leadgen') {
                    continue;
                }
                $id = $change['value']['leadgen_id'] ?? null;
                $data = $id ? $meta->fetchLead($id) : null;
                if (! $data) {
                    continue;
                }
                $f = collect($data['field_data'] ?? [])->mapWithKeys(fn ($x) => [$x['name'] => $x['values'][0] ?? null]);
                $phone = Lead::normalizePhone($f['phone_number'] ?? $f['phone'] ?? '');
                if (! $phone || Lead::where('phone', $phone)->exists()) {
                    continue;
                }
                $campaign = Campaign::where('meta_ad_id', $data['ad_id'] ?? '')->orWhere('meta_form_id', $data['form_id'] ?? '')->first();
                $lead = Lead::create(['name' => $f['full_name'] ?? 'Meta lead', 'phone' => $phone, 'email' => $f['email'] ?? null, 'source' => 'meta_ad',
                    'campaign' => $campaign?->name, 'property_id' => $campaign?->property_id, 'property_type' => $campaign?->property?->type,
                    'whatsapp_opt_in' => (bool) Setting::get('meta_leads_opt_in', false), 'opt_in_source' => 'Meta lead form', 'opt_in_at' => now()]);
                $campaign?->increment('leads_count');
                app(AutomationEngine::class)->fire('lead_created', $lead);
            }
        }
        return response()->json(['ok' => true]);
    }
}
