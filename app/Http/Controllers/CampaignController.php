<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Property;
use App\Models\WhatsappTemplate;
use App\Services\AiService;
use App\Services\MetaAdsService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = Campaign::with('property')->latest()->paginate(25);
        $meta = app(MetaAdsService::class);
        $totals = ['spend' => Campaign::where('channel', 'meta_ads')->sum('spend'), 'leads' => Campaign::sum('leads_count'), 'sent' => Campaign::where('channel', 'whatsapp')->sum('sent'),
            'won' => Lead::where('source', 'meta_ad')->where('stage', 'won')->count()];
        return view('campaigns.index', compact('campaigns', 'totals') + ['title' => __('Ads & campaigns'), 'active' => 'campaigns', 'metaReady' => $meta->ready(), 'waReady' => app(WhatsAppService::class)->apiReady()]);
    }

    public function create(Request $request)
    {
        $channel = $request->query('channel', 'meta_ads');
        $property = $request->property ? Property::with('images')->find($request->property) : null;
        return view('campaigns.create', ['channel' => $channel, 'property' => $property, 'title' => $channel === 'whatsapp' ? __('New WhatsApp campaign') : __('New Instagram / Facebook ad'),
            'active' => 'campaigns', 'properties' => Property::where('status', 'available')->orderBy('title')->get(), 'templates' => WhatsappTemplate::orderBy('name')->get(),
            'cap' => (float) \App\Models\Setting::get('ads_daily_cap', 2000)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'channel' => 'required|in:meta_ads,whatsapp', 'name' => 'required|string|max:120', 'property_id' => 'nullable|exists:properties,id',
            'objective' => 'nullable|in:lead_ads,click_to_whatsapp,traffic,boost', 'daily_budget' => 'nullable|numeric|min:100', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at',
            'headline' => 'nullable|string|max:80', 'text' => 'nullable|string|max:1000', 'radius_km' => 'nullable|integer|min:17|max:80',
            'template_id' => 'nullable|exists:whatsapp_templates,id', 'segment_type' => 'nullable|string', 'segment_stage' => 'nullable|string', 'segment_sector' => 'nullable|string', 'segment_budget' => 'nullable|numeric',
        ]);
        $property = $data['property_id'] ? Property::with('images')->find($data['property_id']) : null;
        $c = Campaign::create([
            'channel' => $data['channel'], 'name' => $data['name'], 'property_id' => $data['property_id'], 'objective' => $data['objective'] ?? null,
            'daily_budget' => $data['daily_budget'] ?? null, 'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null, 'template_id' => $data['template_id'] ?? null,
            'creative' => ['headline' => $data['headline'] ?? null, 'text' => $data['text'] ?? null, 'image_url' => $property?->coverUrl()],
            'audience' => $data['channel'] === 'whatsapp'
                ? array_filter(['type' => $data['segment_type'] ?? null, 'stage' => $data['segment_stage'] ?? null, 'sector' => $data['segment_sector'] ?? null, 'budget' => $data['segment_budget'] ?? null])
                : ['radius_km' => $data['radius_km'] ?? 25],
            'status' => $this->user()->isOwner() ? 'draft' : 'pending_approval', 'created_by' => auth()->id(),
        ]);
        return redirect()->route('campaigns.show', $c)->with('ok', $c->status === 'pending_approval' ? __('Saved. The owner must approve before it runs.') : __('Saved as draft. Review and launch.'));
    }

    public function show(Campaign $campaign)
    {
        $campaign->load('property', 'template');
        if ($campaign->channel === 'meta_ads') {
            app(MetaAdsService::class)->syncInsights($campaign);
        }
        $audienceCount = $campaign->channel === 'whatsapp' ? $this->audience($campaign)->count() : null;
        $leads = Lead::where('campaign', $campaign->name)->latest()->limit(20)->get();
        return view('campaigns.show', ['c' => $campaign, 'audienceCount' => $audienceCount, 'leads' => $leads, 'title' => $campaign->name, 'active' => 'campaigns',
            'visits' => \App\Models\SiteVisit::whereIn('lead_id', Lead::where('campaign', $campaign->name)->pluck('id'))->count(),
            'won' => Lead::where('campaign', $campaign->name)->where('stage', 'won')->count()]);
    }

    private function audience(Campaign $c)
    {
        $a = $c->audience ?? [];
        return Lead::where('whatsapp_opt_in', true)
            ->when($a['type'] ?? null, fn ($q, $v) => $q->where('property_type', $v))
            ->when($a['stage'] ?? null, fn ($q, $v) => $q->where('stage', $v), fn ($q) => $q->open())
            ->when($a['sector'] ?? null, fn ($q, $v) => $q->where('preferred_sectors', 'like', "%$v%"))
            ->when($a['budget'] ?? null, fn ($q, $v) => $q->where('budget_max', '>=', $v));
    }

    public function action(Request $request, Campaign $campaign)
    {
        $action = $request->validate(['action' => 'required|in:launch,pause,resume,approve,send,delete'])['action'];
        $isOwner = $this->user()->isOwner();
        if (in_array($action, ['launch', 'approve', 'send', 'resume', 'delete'], true) && ! $isOwner) {
            abort(403, __('Only the owner can launch campaigns or change budgets.'));
        }
        $meta = app(MetaAdsService::class);
        switch ($action) {
            case 'approve':
                $campaign->update(['status' => 'draft', 'approved_by' => auth()->id()]);
                break;
            case 'launch':
                $campaign->update(['approved_by' => auth()->id()]);
                $meta->launch($campaign);
                AuditLog::record('campaign.launched', $campaign, ['budget' => $campaign->daily_budget]);
                break;
            case 'pause':
            case 'resume':
                $meta->setStatus($campaign, $action === 'pause' ? 'paused' : 'running');
                break;
            case 'send':
                $tpl = $campaign->template;
                if (! $tpl) {
                    return back()->with('bad', __('Choose an approved template first.'));
                }
                $svc = app(WhatsAppService::class);
                $limit = (int) \App\Models\Setting::get('wa_campaign_max', 200);
                $n = 0;
                foreach ($this->audience($campaign)->limit($limit)->get() as $lead) {
                    $params = array_slice([$lead->name, $campaign->property?->title ?? '', $campaign->property ? route('public.property', $campaign->property->slug) : url('/')], 0, substr_count($tpl->body, '{{'));
                    $msg = $svc->sendTemplate($lead, $tpl, $params, $campaign->id);
                    if ($msg->status === 'sent') {
                        $n++;
                    }
                }
                $campaign->update(['status' => 'completed', 'sent' => $campaign->sent + $n, 'approved_by' => auth()->id()]);
                AuditLog::record('campaign.whatsapp_sent', $campaign, ['sent' => $n]);
                return back()->with('ok', __(':n messages sent.', ['n' => $n]));
            case 'delete':
                $campaign->delete();
                return redirect()->route('campaigns.index')->with('ok', __('Deleted.'));
        }
        return back()->with($campaign->error ? 'bad' : 'ok', $campaign->error ?: __('Done.'));
    }

    public function aiCopy(Request $request)
    {
        $p = Property::findOrFail($request->validate(['property_id' => 'required|exists:properties,id'])['property_id']);
        $lang = $request->input('lang', 'en');
        $r = app(AiService::class)->ask('ad_copy', "Write a Facebook/Instagram ad for this property in ".($lang === 'hi' ? 'Hindi' : ($lang === 'hinglish' ? 'Hinglish' : 'English')).". Return JSON with keys headline (max 40 chars) and text (max 300 chars).\nProperty: {$p->title}, {$p->type} in {$p->sector} {$p->city}, ".$p->areaLabel().($p->rate ? ', rate ₹'.number_format($p->rate).' per '.$p->area_unit : '').". Follow Meta housing ad rules: no discrimination, no guaranteed returns.", 'Reply with JSON only.', 300);
        if ($r['ok'] && preg_match('/\{.*\}/s', $r['text'], $m)) {
            return response()->json(['ok' => true] + (array) json_decode($m[0], true));
        }
        return response()->json(['ok' => false, 'error' => $r['error'] ?? 'Could not write copy']);
    }
}
