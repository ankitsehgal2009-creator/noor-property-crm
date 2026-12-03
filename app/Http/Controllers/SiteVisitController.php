<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use App\Services\AutomationEngine;
use Illuminate\Http\Request;

class SiteVisitController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $month = $request->query('month') ? \Carbon\Carbon::parse($request->query('month').'-01') : now()->startOfMonth();
        $day = $request->query('day') ? \Carbon\Carbon::parse($request->query('day')) : null;
        $base = SiteVisit::with(['lead', 'property', 'staff'])->when(! $u->isOwner(), fn ($q) => $q->where('staff_id', $u->id));
        $visits = (clone $base)->when($day, fn ($q) => $q->whereDate('scheduled_at', $day), fn ($q) => $q->where('scheduled_at', '>=', now()->startOfDay()))
            ->orderBy('scheduled_at')->limit(100)->get();
        $monthDays = (clone $base)->whereBetween('scheduled_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->get()
            ->groupBy(fn ($v) => $v->scheduled_at->day)->map->count();
        return view('visits.index', compact('visits', 'month', 'monthDays', 'day') + ['title' => __('Site visits'), 'active' => 'visits',
            'leads' => Lead::visibleTo($u)->open()->orderBy('name')->limit(300)->get(['id', 'name']),
            'properties' => Property::where('status', 'available')->orderBy('title')->get(['id', 'title', 'sector']),
            'staff' => User::whereIn('role', ['owner', 'staff', 'telecaller'])->where('active', true)->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['lead_id' => 'required|exists:leads,id', 'property_id' => 'nullable|exists:properties,id', 'staff_id' => 'nullable|exists:users,id', 'scheduled_at' => 'required|date']);
        $data['staff_id'] ??= $this->user()->id;
        $visit = SiteVisit::create($data);
        $lead = $visit->lead;
        if (in_array($lead->stage, ['new', 'contacted'], true)) {
            $lead->update(['stage' => 'visit']);
        }
        LeadActivity::create(['lead_id' => $lead->id, 'user_id' => auth()->id(), 'type' => 'visit', 'body' => __('Visit booked for :when', ['when' => $visit->scheduled_at->format('d M, h:i A')]).($visit->property ? ' · '.$visit->property->title : '')]);
        app(AutomationEngine::class)->fire('visit_booked', $lead, ['visit' => $visit]);
        return back()->with('ok', __('Site visit booked.'));
    }

    public function update(Request $request, SiteVisit $visit)
    {
        $data = $request->validate(['status' => 'required|in:scheduled,done,cancelled,no_show', 'feedback' => 'nullable|string|max:255', 'rating' => 'nullable|integer|min:1|max:5', 'scheduled_at' => 'nullable|date']);
        $visit->update(array_filter($data, fn ($v) => $v !== null));
        if ($data['status'] === 'done') {
            LeadActivity::create(['lead_id' => $visit->lead_id, 'user_id' => auth()->id(), 'type' => 'visit', 'body' => __('Visit done').($data['feedback'] ? ': '.$data['feedback'] : '')]);
            $visit->lead->update(['last_contacted_at' => now()]);
        }
        return back()->with('ok', __('Saved.'));
    }

    public function destroy(SiteVisit $visit)
    {
        $visit->delete();
        return back()->with('ok', __('Deleted.'));
    }
}
