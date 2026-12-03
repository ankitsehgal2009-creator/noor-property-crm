<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from') ? \Carbon\Carbon::parse($request->query('from')) : now()->subDays(30)->startOfDay();
        $to = $request->query('to') ? \Carbon\Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        $leads = Lead::whereBetween('created_at', [$from, $to]);
        $bySource = (clone $leads)->selectRaw('source, count(*) n, sum(case when stage = \'won\' then 1 else 0 end) won')->groupBy('source')->get();
        $byStage = Lead::selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage');
        $staff = User::whereIn('role', ['owner', 'staff', 'telecaller'])->get()->map(fn ($u) => (object) [
            'user' => $u,
            'calls' => LeadActivity::where('user_id', $u->id)->where('type', 'call')->whereBetween('created_at', [$from, $to])->count(),
            'visits' => SiteVisit::where('staff_id', $u->id)->where('status', 'done')->whereBetween('scheduled_at', [$from, $to])->count(),
            'deals' => Deal::where('staff_id', $u->id)->whereBetween('created_at', [$from, $to])->count(),
            'missed' => \App\Models\Task::pending()->where('assigned_to', $u->id)->where('due_at', '<', now()->startOfDay())->count(),
        ]);
        $months = collect(range(11, 0))->map(function ($i) {
            $m = now()->subMonths($i);
            $q = Deal::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->where('stage', '!=', 'cancelled');
            return ['label' => $m->format('M'), 'deals' => (clone $q)->count(), 'commission' => (float) (clone $q)->sum('commission_amount'), 'leads' => Lead::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count()];
        });
        return view('reports', compact('from', 'to', 'bySource', 'byStage', 'staff', 'months') + ['title' => __('Reports'), 'active' => 'reports',
            'total' => (clone $leads)->count(), 'won' => (clone $leads)->where('stage', 'won')->count(), 'lostReasons' => Lead::where('stage', 'lost')->whereNotNull('lost_reason')->selectRaw('lost_reason, count(*) n')->groupBy('lost_reason')->orderByDesc('n')->limit(6)->pluck('n', 'lost_reason')]);
    }
}
