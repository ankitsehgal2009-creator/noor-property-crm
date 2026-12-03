<?php

namespace App\Http\Controllers;

use App\Models\CompetitorListing;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyPriceHistory;
use App\Services\DigestService;
use Illuminate\Http\Request;

class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type', 'plot');
        $thisMonth = Deal::where('stage', '!=', 'cancelled')->where('created_at', '>=', now()->startOfMonth());
        $lastMonth = Deal::where('stage', '!=', 'cancelled')->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()]);

        // Average asking rate per sector over 12 months (own listings + price history)
        $sectors = Property::where('type', $type)->whereNotNull('sector')->selectRaw('sector, count(*) n')->groupBy('sector')->orderByDesc('n')->limit(4)->pluck('sector');
        $trend = [];
        foreach ($sectors as $s) {
            $ids = Property::where('type', $type)->where('sector', $s)->pluck('id');
            $trend[$s] = collect(range(11, 0))->map(function ($i) use ($ids) {
                $end = now()->subMonths($i)->endOfMonth();
                $hist = PropertyPriceHistory::whereIn('property_id', $ids)->where('created_at', '<=', $end)->avg('rate');
                $cur = Property::whereIn('id', $ids)->where('created_at', '<=', $end)->avg('rate');
                return round((float) ($hist ?: $cur), 0);
            })->all();
        }
        $myAvg = Property::where('type', $type)->where('status', 'available')->avg('rate');
        $comps = CompetitorListing::selectRaw('competitor, count(*) listings, avg(rate) avg_rate, max(seen_on) last_seen')->groupBy('competitor')->orderByDesc('listings')->get();

        return view('owner', [
            'title' => __("Owner's view"), 'subtitle' => __('Only the owner sees this page.'), 'active' => 'owner', 'type' => $type,
            'revenue' => (clone $thisMonth)->sum('commission_amount'), 'revenueLast' => (clone $lastMonth)->sum('commission_amount'),
            'pipeline' => Lead::open()->sum('budget_max'), 'openDeals' => Deal::whereNotIn('stage', ['closed', 'cancelled'])->count(),
            'conversion' => ($n = Lead::where('created_at', '>=', now()->subDays(90))->count()) ? round(Lead::where('created_at', '>=', now()->subDays(90))->where('stage', 'won')->count() * 100 / $n, 1) : 0,
            'commissionPending' => Deal::where('stage', '!=', 'cancelled')->selectRaw('sum(commission_amount - commission_received) s')->value('s'),
            'paymentsDue' => Payment::whereNull('paid_date')->whereDate('due_date', '<=', now()->addDays(14))->with('deal')->orderBy('due_date')->get(),
            'trend' => $trend, 'myAvg' => $myAvg, 'comps' => $comps, 'listings' => CompetitorListing::latest()->limit(20)->get(),
            'digest' => app(DigestService::class)->build(),
        ]);
    }

    public function storeCompetitor(Request $request)
    {
        CompetitorListing::create($request->validate(['competitor' => 'required|string|max:120', 'property_type' => 'nullable|string|max:30', 'sector' => 'nullable|string|max:80',
            'area' => 'nullable|numeric', 'area_unit' => 'nullable|string|max:10', 'rate' => 'nullable|numeric', 'source' => 'nullable|string|max:255', 'note' => 'nullable|string|max:500', 'seen_on' => 'nullable|date']));
        return back()->with('ok', __('Competitor listing added.'));
    }

    public function deleteCompetitor(CompetitorListing $competitor)
    {
        $competitor->delete();
        return back()->with('ok', __('Deleted.'));
    }

    public function sendDigest()
    {
        $r = app(DigestService::class)->send();
        return back()->with('ok', __('Digest sent: :r', ['r' => $r]));
    }
}
