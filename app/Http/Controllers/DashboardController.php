<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $u = $this->user();
        if ($u->isPartner()) {
            return redirect()->route('leads.index');
        }
        $tasksToday = Task::pending()->visibleTo($u)->with('lead')->where('due_at', '<=', now()->endOfDay())->orderBy('due_at')->limit(8)->get();
        $overdue = Task::pending()->visibleTo($u)->where('due_at', '<', now()->startOfDay())->count();
        $visits = SiteVisit::with(['lead', 'property', 'staff'])->whereDate('scheduled_at', today())
            ->when(! $u->isOwner(), fn ($q) => $q->where('staff_id', $u->id))->orderBy('scheduled_at')->get();
        $newLeads = Lead::visibleTo($u)->whereDate('created_at', today());
        $newBySource = (clone $newLeads)->selectRaw('source, count(*) n')->groupBy('source')->pluck('n', 'source');
        $matches = Lead::visibleTo($u)->open()->where('created_at', '>=', now()->subDays(7))->latest()->limit(6)->get()
            ->map(fn ($l) => ['lead' => $l, 'props' => $l->matchingProperties()->with('images')->limit(3)->get()])
            ->filter(fn ($m) => $m['props']->isNotEmpty())->take(3);
        $pendingPayments = $u->isOwner() ? Payment::whereNull('paid_date')->whereDate('due_date', '<=', now()->addDays(7))->sum('amount') : null;
        $todos = Task::pending()->where('kind', 'todo')->visibleTo($u)->latest()->limit(6)->get();

        // last 7 months of closed deal value for the chart
        $trend = collect(range(6, 0))->map(function ($i) {
            $m = now()->subMonths($i);
            return ['label' => $m->format('M'), 'value' => (float) Deal::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->where('stage', '!=', 'cancelled')->sum('deal_value')];
        });

        return view('dashboard', [
            'title' => __('Good :part, :name', ['part' => now()->hour < 12 ? __('morning') : (now()->hour < 17 ? __('afternoon') : __('evening')), 'name' => explode(' ', $u->name)[0]]),
            'subtitle' => now()->translatedFormat('l, j F').' · '.\App\Models\Setting::get('business_city', 'New Chandigarh'),
            'active' => 'dashboard',
            'tasksToday' => $tasksToday, 'overdue' => $overdue, 'visits' => $visits,
            'newCount' => (clone $newLeads)->count(), 'newBySource' => $newBySource,
            'matches' => $matches, 'pendingPayments' => $pendingPayments, 'todos' => $todos, 'trend' => $trend,
            'followCount' => Task::pending()->visibleTo($u)->where('due_at', '<=', now()->endOfDay())->count(),
            'available' => Property::where('status', 'available')->count(),
            'pipeline' => Lead::visibleTo($u)->open()->selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage'),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $u = $this->user();
        $leads = $q === '' ? collect() : Lead::visibleTo($u)->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', '%'.Lead::normalizePhone($q).'%')->orWhere('email', 'like', "%$q%"))->limit(20)->get();
        $props = $q === '' ? collect() : Property::where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('code', 'like', "%$q%")->orWhere('sector', 'like', "%$q%"))->limit(20)->get();
        return view('search', ['title' => __('Search'), 'subtitle' => $q, 'active' => '', 'leads' => $leads, 'props' => $props, 'q' => $q]);
    }
}
