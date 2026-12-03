<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\AiService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $visible = $u->isOwner() ? null : Lead::visibleTo($u)->pluck('id');
        $threads = WhatsappMessage::selectRaw("phone, max(id) as last_id, sum(case when direction = 'in' and status = 'received' then 1 else 0 end) as unread")
            ->when($visible, fn ($q) => $q->whereIn('lead_id', $visible))
            ->groupBy('phone')->orderByDesc('last_id')->limit(100)->get();
        $last = WhatsappMessage::with('lead.assignee')->whereIn('id', $threads->pluck('last_id'))->get()->keyBy('id');
        return view('whatsapp.index', ['threads' => $threads, 'last' => $last, 'title' => __('WhatsApp inbox'), 'active' => 'whatsapp',
            'wa' => app(WhatsAppService::class)]);
    }

    public function thread(string $phone)
    {
        $messages = WhatsappMessage::where('phone', $phone)->orderBy('id')->limit(300)->get();
        $lead = $messages->firstWhere('lead_id')?->lead ?? Lead::where('phone', 'like', '%'.substr($phone, -10))->first();
        if ($lead) {
            abort_unless(Lead::visibleTo($this->user())->whereKey($lead->id)->exists(), 403);
        } else {
            abort_unless($this->user()->isOwner(), 403);
        }
        WhatsappMessage::where('phone', $phone)->where('direction', 'in')->where('status', 'received')->update(['status' => 'read']);
        $lastIn = $messages->where('direction', 'in')->last();
        $windowOpen = $lastIn && $lastIn->created_at->gt(now()->subDay());
        $draft = null;
        if (request('draft') && $lastIn) {
            $r = app(AiService::class)->ask('whatsapp_reply', "Draft a short, helpful WhatsApp reply (Hinglish if the customer used Hinglish) to this customer message:\n\"{$lastIn->body}\"\nCustomer: ".($lead?->name ?? 'unknown').'. Do not promise prices or availability you do not know.', '', 250);
            $draft = $r['ok'] ? $r['text'] : null;
        }
        return view('whatsapp.thread', ['messages' => $messages, 'lead' => $lead, 'phone' => $phone, 'windowOpen' => $windowOpen, 'draft' => $draft,
            'templates' => WhatsappTemplate::orderBy('name')->get(), 'wa' => app(WhatsAppService::class),
            'title' => $lead?->name ?? '+'.$phone, 'subtitle' => '+'.$phone, 'active' => 'whatsapp']);
    }

    public function send(Request $request, string $phone)
    {
        $data = $request->validate(['body' => 'nullable|string|max:4000', 'template_id' => 'nullable|exists:whatsapp_templates,id']);
        $svc = app(WhatsAppService::class);
        $lead = Lead::where('phone', 'like', '%'.substr($phone, -10))->first();
        if (! empty($data['template_id'])) {
            $tpl = WhatsappTemplate::find($data['template_id']);
            $msg = $svc->sendTemplate($lead ?? $phone, $tpl, array_slice([$lead?->name ?? '', \App\Models\Setting::get('business_name', '')], 0, substr_count($tpl->body, '{{')));
        } else {
            $msg = $svc->sendText($lead ?? $phone, (string) $data['body']);
        }
        if ($lead && $msg->status === 'sent') {
            $lead->update(['last_contacted_at' => now()]);
        }
        return back()->with($msg->status === 'failed' ? 'bad' : 'ok', $msg->status === 'failed' ? __('Not sent: :e', ['e' => $msg->error]) : __('Sent.'));
    }
}
