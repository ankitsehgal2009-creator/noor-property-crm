<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\Task;
use App\Services\AiService;
use Illuminate\Http\Request;

/** AI assistant that answers in Hindi, English or Hinglish using a snapshot of live CRM data. */
class AssistantController extends Controller
{
    public function index()
    {
        return view('assistant', ['title' => __('AI assistant'), 'subtitle' => __('Ask about your leads, follow-ups and stock in Hindi, English or Hinglish'), 'active' => 'assistant',
            'history' => session('assistant', []), 'enabled' => app(AiService::class)->enabled()]);
    }

    public function ask(Request $request)
    {
        $q = $request->validate(['q' => 'required|string|max:1000'])['q'];
        $u = $this->user();
        $snapshot = [
            'today' => now()->toDateString(),
            'hot_leads' => Lead::visibleTo($u)->open()->where('temperature', 'hot')->latest()->limit(15)->get()->map(fn ($l) => "{$l->name} ({$l->stage}) wants ".trim($l->property_type.' '.$l->preferred_sectors).' budget '.$l->budgetLabel()),
            'stage_counts' => Lead::visibleTo($u)->selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage'),
            'source_counts_30d' => Lead::visibleTo($u)->where('created_at', '>=', now()->subDays(30))->selectRaw('source, count(*) n')->groupBy('source')->pluck('n', 'source'),
            'followups_today' => Task::pending()->visibleTo($u)->whereDate('due_at', today())->with('lead')->get()->map(fn ($t) => $t->title),
            'overdue_followups' => Task::pending()->visibleTo($u)->where('due_at', '<', now()->startOfDay())->count(),
            'visits_today' => SiteVisit::with('lead')->whereDate('scheduled_at', today())->get()->map(fn ($v) => $v->scheduled_at->format('H:i').' '.$v->lead?->name),
            'available_stock' => Property::where('status', 'available')->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type'),
        ];
        $r = app(AiService::class)->ask('assistant', "CRM data (JSON):\n".json_encode($snapshot, JSON_UNESCAPED_UNICODE)."\n\nQuestion: {$q}",
            'You are the CRM assistant for a property broker. Answer briefly using only the CRM data given. Reply in the same language style the user wrote in (Hindi, English or Hinglish). If data is missing, say so.', 600);
        $history = array_slice(array_merge(session('assistant', []), [['q' => $q, 'a' => $r['ok'] ? $r['text'] : $r['error'], 'ok' => $r['ok']]]), -10);
        session(['assistant' => $history]);
        return back();
    }
}
