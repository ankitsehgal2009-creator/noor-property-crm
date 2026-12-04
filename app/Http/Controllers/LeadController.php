<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\Setting;
use App\Models\ShareLink;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Services\AiService;
use App\Services\AutomationEngine;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $view = $request->query('view', session('leads_view', 'board'));
        session(['leads_view' => $view]);
        $q = Lead::visibleTo($u)->with(['assignee', 'partner'])
            ->when($request->q, fn ($w, $s) => $w->where(fn ($x) => $x->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when($request->stage, fn ($w, $v) => $w->where('stage', $v))
            ->when($request->source, fn ($w, $v) => $w->where('source', $v))
            ->when($request->temperature, fn ($w, $v) => $w->where('temperature', $v))
            ->when($request->assigned, fn ($w, $v) => $w->where('assigned_to', $v));

        $stats = ['total' => Lead::visibleTo($u)->count(), 'hot' => Lead::visibleTo($u)->open()->where('temperature', 'hot')->count(),
            'pipeline' => Lead::visibleTo($u)->open()->sum('budget_max')];

        if ($view === 'board') {
            $columns = [];
            foreach (array_diff(Lead::STAGES, ['lost']) as $stage) {
                $col = (clone $q)->where('stage', $stage)->latest()->limit(60)->get();
                $columns[$stage] = ['leads' => $col, 'value' => $col->sum('budget_max')];
            }
            return view('leads.board', compact('columns', 'stats') + ['title' => __('All leads'), 'active' => 'leads', 'staff' => $this->staff()]);
        }
        $leads = $q->latest()->paginate(30)->withQueryString();
        return view('leads.index', compact('leads', 'stats') + ['title' => __('All leads'), 'active' => 'leads', 'staff' => $this->staff()]);
    }

    private function staff()
    {
        return User::whereIn('role', ['owner', 'staff', 'telecaller'])->where('active', true)->orderBy('name')->get();
    }

    public function create(Request $request)
    {
        return view('leads.form', ['lead' => new Lead(['source' => $this->user()->isPartner() ? 'partner' : 'walk_in', 'temperature' => 'warm', 'stage' => 'new', 'area_unit' => 'sqyd']),
            'title' => __('Add lead'), 'active' => 'leads', 'staff' => $this->staff(), 'partners' => User::where('role', 'partner')->orderBy('name')->get(),
            'prefill' => $request->only(['name', 'phone', 'property_id'])]);
    }

    private function rules(?Lead $lead = null): array
    {
        return [
            'name' => 'required|string|max:120', 'phone' => 'required|string|max:20', 'alt_phone' => 'nullable|string|max:20', 'email' => 'nullable|email',
            'source' => ['required', Rule::in(Lead::SOURCES)], 'purpose' => 'required|in:buy,rent,sell', 'property_type' => ['nullable', Rule::in(Property::TYPES)],
            'preferred_sectors' => 'nullable|string|max:255', 'budget_min' => 'nullable|numeric|min:0', 'budget_max' => 'nullable|numeric|min:0',
            'area_min' => 'nullable|numeric|min:0', 'area_max' => 'nullable|numeric|min:0', 'area_unit' => 'nullable|string|max:10',
            'stage' => ['required', Rule::in(Lead::STAGES)], 'temperature' => ['required', Rule::in(Lead::TEMPS)],
            'assigned_to' => 'nullable|exists:users,id', 'partner_id' => 'nullable|exists:users,id', 'property_id' => 'nullable|exists:properties,id',
            'whatsapp_opt_in' => 'nullable|boolean', 'next_follow_up' => 'nullable|date', 'notes' => 'nullable|string|max:5000', 'lost_reason' => 'nullable|string|max:255',
        ];
    }

    public function store(Request $request)
    {
        $u = $this->user();
        \App\Support\Limits::guard('max_leads');
        $data = $request->validate($this->rules());
        $data['phone'] = Lead::normalizePhone($data['phone']);
        $dupe = Lead::where('phone', $data['phone'])->first();
        if ($dupe) {
            // Duplicate protection: first owner keeps the lead
            if ($u->isPartner() || ! $u->canSeeAllLeads()) {
                return back()->withInput()->with('bad', __('This phone number is already in the CRM. The lead stays with whoever added it first.'));
            }
            return redirect()->route('leads.show', $dupe)->with('bad', __('This phone number already exists. Opened the existing lead.'));
        }
        if ($u->isPartner()) {
            $data['partner_id'] = $u->id;
            $data['source'] = 'partner';
            unset($data['assigned_to']);
        } elseif ($u->isStaff() && empty($data['assigned_to'])) {
            $data['assigned_to'] = $u->id;
        }
        $data['created_by'] = $u->id;
        if (! empty($data['whatsapp_opt_in'])) {
            $data += ['opt_in_source' => 'added by '.$u->name, 'opt_in_at' => now()];
        }
        $lead = Lead::create($data);
        LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $u->id, 'type' => 'system', 'body' => __('Lead added (source: :s)', ['s' => __($lead->source)])]);
        if ($lead->next_follow_up) {
            Task::create(['kind' => 'follow_up', 'title' => __('Follow up with :name', ['name' => $lead->name]), 'lead_id' => $lead->id, 'assigned_to' => $lead->assigned_to, 'due_at' => $lead->next_follow_up->setTime(10, 0), 'created_by' => $u->id]);
        }
        app(AutomationEngine::class)->fire('lead_created', $lead);
        return redirect()->route('leads.show', $lead)->with('ok', __('Lead added.'));
    }

    public function show(Lead $lead)
    {
        $this->authorizeLead($lead);
        $lead->load(['assignee', 'partner', 'property', 'activities.user', 'tasks' => fn ($q) => $q->latest(), 'visits.property']);
        $matches = $this->user()->isPartner() ? collect() : $lead->matchingProperties()->with('images')->limit(8)->get();
        $templates = WhatsappTemplate::orderBy('name')->get();
        $vars = ['name' => $lead->name, 'broker' => Setting::get('business_name'), 'property' => $lead->property?->title, 'link' => $lead->property ? route('public.property', $lead->property->slug) : url('/')];
        return view('leads.show', compact('lead', 'matches', 'templates', 'vars') + ['title' => $lead->name, 'active' => 'leads',
            'subtitle' => __($lead->source).' · '.$lead->created_at->diffForHumans(), 'staff' => $this->staff(),
            'shares' => ShareLink::where('lead_id', $lead->id)->latest()->get(), 'wa' => app(WhatsAppService::class)]);
    }

    public function edit(Lead $lead)
    {
        $this->authorizeLead($lead);
        return view('leads.form', ['lead' => $lead, 'title' => __('Edit lead'), 'active' => 'leads', 'staff' => $this->staff(), 'partners' => User::where('role', 'partner')->orderBy('name')->get(), 'prefill' => []]);
    }

    public function update(Request $request, Lead $lead)
    {
        $this->authorizeLead($lead);
        $data = $request->validate($this->rules($lead));
        $data['phone'] = Lead::normalizePhone($data['phone']);
        $data['whatsapp_opt_in'] = $request->boolean('whatsapp_opt_in');
        if ($data['whatsapp_opt_in'] && ! $lead->whatsapp_opt_in) {
            $data += ['opt_in_source' => 'marked by '.$this->user()->name, 'opt_in_at' => now()];
        }
        if ($this->user()->isPartner()) {
            unset($data['assigned_to'], $data['partner_id'], $data['stage']);
        }
        $oldStage = $lead->stage;
        $lead->update($data);
        if ($oldStage !== $lead->stage) {
            LeadActivity::create(['lead_id' => $lead->id, 'user_id' => auth()->id(), 'type' => 'stage', 'body' => __(':a → :b', ['a' => __($oldStage), 'b' => __($lead->stage)])]);
        }
        return redirect()->route('leads.show', $lead)->with('ok', __('Saved.'));
    }

    public function destroy(Lead $lead)
    {
        abort_unless($this->user()->isOwner(), 403);
        AuditLog::record('lead.deleted', $lead, ['name' => $lead->name, 'phone' => $lead->phone]);
        $lead->delete();
        return redirect()->route('leads.index')->with('ok', __('Lead deleted.'));
    }

    public function stage(Request $request, Lead $lead)
    {
        $this->authorizeLead($lead);
        abort_if($this->user()->isPartner(), 403);
        $data = $request->validate(['stage' => ['required', Rule::in(Lead::STAGES)]]);
        if ($lead->stage !== $data['stage']) {
            LeadActivity::create(['lead_id' => $lead->id, 'user_id' => auth()->id(), 'type' => 'stage', 'body' => __(':a → :b', ['a' => __($lead->stage), 'b' => __($data['stage'])])]);
            $lead->update(['stage' => $data['stage']]);
        }
        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    public function activity(Request $request, Lead $lead)
    {
        $this->authorizeLead($lead);
        $data = $request->validate([
            'type' => 'required|in:call,whatsapp,note,visit,email', 'outcome' => 'nullable|string|max:40', 'body' => 'nullable|string|max:3000',
            'next_follow_up' => 'nullable|date', 'temperature' => ['nullable', Rule::in(Lead::TEMPS)],
        ]);
        LeadActivity::create(['lead_id' => $lead->id, 'user_id' => auth()->id(), 'type' => $data['type'], 'outcome' => $data['outcome'] ?? null, 'body' => $data['body'] ?? null]);
        $update = [];
        if (in_array($data['type'], ['call', 'whatsapp', 'visit', 'email'], true)) {
            $update['last_contacted_at'] = now();
            if ($lead->stage === 'new') {
                $update['stage'] = 'contacted';
            }
            Task::pending()->where('lead_id', $lead->id)->where('kind', 'follow_up')->where('due_at', '<=', now()->endOfDay())->update(['done_at' => now()]);
        }
        if (! empty($data['temperature'])) {
            $update['temperature'] = $data['temperature'];
        }
        if (! empty($data['next_follow_up'])) {
            $update['next_follow_up'] = $data['next_follow_up'];
            Task::create(['kind' => 'follow_up', 'title' => __('Follow up with :name', ['name' => $lead->name]), 'lead_id' => $lead->id,
                'assigned_to' => $lead->assigned_to ?? auth()->id(), 'due_at' => \Carbon\Carbon::parse($data['next_follow_up'])->setTime(10, 0), 'created_by' => auth()->id()]);
        }
        $lead->update($update);
        return back()->with('ok', __('Saved.'));
    }

    public function share(Request $request, Lead $lead)
    {
        $this->authorizeLead($lead);
        $data = $request->validate(['property_ids' => 'required|array|min:1|max:12', 'property_ids.*' => 'exists:properties,id']);
        $link = ShareLink::create(['lead_id' => $lead->id, 'client_name' => $lead->name, 'property_ids' => array_map('intval', $data['property_ids']), 'created_by' => auth()->id(),
            'expires_at' => now()->addDays((int) Setting::get('share_link_days', 30))]);
        LeadActivity::create(['lead_id' => $lead->id, 'user_id' => auth()->id(), 'type' => 'system', 'body' => __('Shared :n properties: :url', ['n' => count($data['property_ids']), 'url' => $link->url()])]);
        $text = __('Hello :name, here are the properties I picked for you: :url', ['name' => $lead->name, 'url' => $link->url()]);
        return back()->with('ok', __('Client link created.'))->with('share_url', $link->url())->with('share_wa', WhatsAppService::link($lead->phone, $text));
    }

    /** AI: suggested follow-up message in English, Hindi or Hinglish. */
    public function suggest(Request $request, Lead $lead)
    {
        $this->authorizeLead($lead);
        $lang = $request->query('lang', 'hinglish');
        $history = $lead->activities()->limit(6)->get()->map(fn ($a) => $a->created_at->format('d M').' '.$a->type.': '.$a->body)->implode("\n");
        $r = app(AiService::class)->ask('followup', "Write a short, polite WhatsApp follow-up (max 60 words) in {$lang} to {$lead->name}, who wants: ".trim($lead->property_type.' '.$lead->preferred_sectors).", budget {$lead->budgetLabel()}, stage {$lead->stage}.\nRecent history:\n{$history}\nNo emojis overload, no false urgency.", '', 300);
        return response()->json($r);
    }

    /** Paste a WhatsApp enquiry → structured lead fields (AI), falls back to simple parsing. */
    public function parse(Request $request)
    {
        $text = (string) $request->validate(['text' => 'required|string|max:3000'])['text'];
        $fields = ['phone' => preg_match('/(\+?91[\s-]?)?[6-9]\d{9}/', preg_replace('/\s+/', '', $text), $m) ? Lead::normalizePhone($m[0]) : null];
        $ai = app(AiService::class);
        if ($ai->enabled()) {
            $r = $ai->ask('lead_parse', "Extract lead details from this message as JSON with keys: name, phone, property_type (one of ".implode(',', Property::TYPES)."), preferred_sectors, budget_max (number in rupees), area_min, area_unit (sqyd/sqft/marla/kanal), purpose (buy/rent). Use null if unknown. Message:\n".$text, 'Reply with JSON only.', 300);
            if ($r['ok'] && preg_match('/\{.*\}/s', $r['text'], $j)) {
                $fields = array_filter((array) json_decode($j[0], true), fn ($v) => $v !== null && $v !== '') + $fields;
            }
        }
        return redirect()->route('leads.create', array_filter(['name' => $fields['name'] ?? null, 'phone' => $fields['phone'] ?? null]))
            ->withInput(array_filter($fields + ['notes' => $text, 'source' => 'whatsapp']))->with('ok', __('Details filled from the message. Check them before saving.'));
    }

    public function export()
    {
        AuditLog::record('leads.exported');
        $file = 'leads-'.now()->format('Y-m-d').'.csv';
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Phone', 'Email', 'Source', 'Purpose', 'Type', 'Sectors', 'Budget min', 'Budget max', 'Stage', 'Temperature', 'Assigned to', 'Created']);
            Lead::with('assignee')->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $l) {
                    fputcsv($out, [$l->name, $l->phone, $l->email, $l->source, $l->purpose, $l->property_type, $l->preferred_sectors, $l->budget_min, $l->budget_max, $l->stage, $l->temperature, $l->assignee?->name, $l->created_at]);
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h))), fgetcsv($fh) ?: []);
        $added = 0;
        $skipped = 0;
        while (($row = fgetcsv($fh)) !== false) {
            $r = array_combine(array_slice($header, 0, count($row)), array_slice($row, 0, count($header)));
            $phone = Lead::normalizePhone($r['phone'] ?? $r['mobile'] ?? '');
            if (! $phone || empty($r['name']) || Lead::where('phone', $phone)->exists()) {
                $skipped++;
                continue;
            }
            Lead::create(['name' => $r['name'], 'phone' => $phone, 'email' => $r['email'] ?? null, 'source' => in_array($r['source'] ?? '', Lead::SOURCES, true) ? $r['source'] : 'portal',
                'property_type' => in_array($r['type'] ?? '', Property::TYPES, true) ? $r['type'] : null, 'preferred_sectors' => $r['sectors'] ?? null,
                'budget_max' => is_numeric($r['budget max'] ?? null) ? $r['budget max'] : null, 'notes' => $r['notes'] ?? null, 'created_by' => auth()->id()]);
            $added++;
        }
        fclose($fh);
        return back()->with('ok', __(':a leads imported, :s skipped (duplicates or missing phone).', ['a' => $added, 's' => $skipped]));
    }

    private function authorizeLead(Lead $lead): void
    {
        abort_unless(Lead::visibleTo($this->user())->whereKey($lead->id)->exists(), 403);
    }
}
