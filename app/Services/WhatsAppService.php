<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Setting;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp sending. Three modes, chosen in Admin → Integrations:
 *  - "link":     click-to-chat wa.me links only (free, no approval, staff press Send)
 *  - "cloud":    official WhatsApp Cloud API with the broker's own number
 *  - "engage":   Sehgal Engage (Ankit's WhatsApp CRM) API, which wraps the same Cloud API
 */
class WhatsAppService
{
    public function mode(): string
    {
        return Setting::get('wa_mode', 'link');
    }

    public function apiReady(): bool
    {
        return match ($this->mode()) {
            'cloud' => Setting::get('wa_access_token') && Setting::get('wa_phone_number_id'),
            'engage' => Setting::get('engage_api_url') && Setting::get('engage_api_key'),
            default => false,
        };
    }

    public static function link(string $phone, string $text = ''): string
    {
        $p = Lead::normalizePhone($phone);
        $p = strlen($p) === 10 ? '91'.$p : $p;
        return 'https://wa.me/'.$p.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    /** Free-text reply: only allowed inside the 24-hour window after the customer wrote. */
    public function sendText(Lead|string $to, string $body, ?int $userId = null): WhatsappMessage
    {
        [$phone, $lead] = $this->target($to);
        $msg = WhatsappMessage::create(['lead_id' => $lead?->id, 'phone' => $phone, 'direction' => 'out', 'body' => $body, 'user_id' => $userId ?? auth()->id()]);
        if (! $this->apiReady()) {
            $msg->update(['status' => 'failed', 'error' => 'API not connected; use the WhatsApp link instead']);
            return $msg;
        }
        return $this->dispatch($msg, ['type' => 'text', 'text' => ['body' => $body, 'preview_url' => true]]);
    }

    /** Template message: required outside the 24-hour window. Params fill {{1}}, {{2}} … */
    public function sendTemplate(Lead|string $to, WhatsappTemplate $tpl, array $params = [], ?int $campaignId = null): WhatsappMessage
    {
        [$phone, $lead] = $this->target($to);
        $preview = $tpl->body;
        foreach (array_values($params) as $i => $v) {
            $preview = str_replace('{{'.($i + 1).'}}', (string) $v, $preview);
        }
        $msg = WhatsappMessage::create(['lead_id' => $lead?->id, 'phone' => $phone, 'direction' => 'out', 'body' => $preview,
            'template' => $tpl->name, 'campaign_id' => $campaignId, 'user_id' => auth()->id()]);

        if ($lead && Setting::get('wa_require_opt_in', true) && ! $lead->whatsapp_opt_in) {
            $msg->update(['status' => 'failed', 'error' => 'No WhatsApp opt-in recorded for this lead']);
            return $msg;
        }
        if (! $this->apiReady()) {
            $msg->update(['status' => 'failed', 'error' => 'API not connected']);
            return $msg;
        }
        $components = $params ? [['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($params))]] : [];
        return $this->dispatch($msg, ['type' => 'template', 'template' => ['name' => $tpl->name, 'language' => ['code' => $tpl->language === 'hi' ? 'hi' : 'en'], 'components' => $components]]);
    }

    private function dispatch(WhatsappMessage $msg, array $payload): WhatsappMessage
    {
        // Daily cap protects the number's quality rating
        $cap = (int) Setting::get('wa_daily_cap', 250);
        if ($cap > 0 && WhatsappMessage::where('direction', 'out')->whereDate('created_at', today())->whereIn('status', ['sent', 'delivered', 'read'])->count() >= $cap) {
            $msg->update(['status' => 'failed', 'error' => 'Daily sending limit reached']);
            return $msg;
        }
        try {
            if ($this->mode() === 'engage') {
                $r = Http::timeout(30)->withToken(Setting::get('engage_api_key'))
                    ->post(rtrim(Setting::get('engage_api_url'), '/').'/api/messages', ['to' => $msg->phone] + $payload)->throw()->json();
                $id = $r['id'] ?? $r['message_id'] ?? null;
            } else {
                $version = Setting::get('meta_graph_version', 'v21.0');
                $r = Http::timeout(30)->withToken(Setting::get('wa_access_token'))
                    ->post("https://graph.facebook.com/{$version}/".Setting::get('wa_phone_number_id').'/messages',
                        ['messaging_product' => 'whatsapp', 'to' => $msg->phone] + $payload)->throw()->json();
                $id = $r['messages'][0]['id'] ?? null;
            }
            $msg->update(['status' => 'sent', 'wa_message_id' => $id]);
        } catch (\Throwable $e) {
            $msg->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
        return $msg;
    }

    private function target(Lead|string $to): array
    {
        if ($to instanceof Lead) {
            return [$to->waPhone(), $to];
        }
        $p = Lead::normalizePhone($to);
        $p = strlen($p) === 10 ? '91'.$p : $p;
        $lead = Lead::where('phone', 'like', '%'.substr($p, -10))->first();
        return [$p, $lead];
    }

    /** Submit a template to Meta for approval (Cloud API mode). */
    public function submitTemplate(WhatsappTemplate $tpl): void
    {
        if ($this->mode() !== 'cloud' || ! Setting::get('wa_business_account_id')) {
            return;
        }
        $version = Setting::get('meta_graph_version', 'v21.0');
        $body = preg_replace('/\{(name|property|price|link|broker|time)\}/', '{{1}}', $tpl->body);
        try {
            Http::withToken(Setting::get('wa_access_token'))->post("https://graph.facebook.com/{$version}/".Setting::get('wa_business_account_id').'/message_templates', [
                'name' => \Illuminate\Support\Str::snake($tpl->name), 'language' => $tpl->language === 'hi' ? 'hi' : 'en',
                'category' => strtoupper($tpl->category), 'components' => [['type' => 'BODY', 'text' => $body]],
            ])->throw();
            $tpl->update(['meta_status' => 'pending']);
        } catch (\Throwable $e) {
            $tpl->update(['meta_status' => 'rejected', 'rejection_reason' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }
}
