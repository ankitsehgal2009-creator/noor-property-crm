<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PartnerController extends Controller
{
    public function index()
    {
        $month = now()->startOfMonth();
        $partners = User::where('role', 'partner')->orderBy('company')->get()->map(function ($p) use ($month) {
            $deals = Deal::where('partner_id', $p->id)->where('stage', '!=', 'cancelled')->get();
            return (object) [
                'user' => $p,
                'leads' => Lead::where('partner_id', $p->id)->where('created_at', '>=', $month)->count(),
                'leads_total' => Lead::where('partner_id', $p->id)->count(),
                'visits' => \App\Models\SiteVisit::whereIn('lead_id', Lead::where('partner_id', $p->id)->pluck('id'))->where('status', 'done')->count(),
                'deals' => $deals->count(),
                'payable' => $deals->where('partner_paid', false)->sum(fn ($d) => $d->partnerPayable()),
            ];
        });
        $unpaid = Deal::with('partner')->whereNotNull('partner_id')->where('partner_paid', false)->where('stage', '!=', 'cancelled')->get();
        return view('partners.index', ['partners' => $partners, 'unpaid' => $unpaid, 'title' => __('Channel partners'), 'active' => 'partners',
            'leadShare' => Lead::count() ? round(Lead::whereNotNull('partner_id')->count() * 100 / Lead::count()) : 0]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'company' => 'nullable|string|max:120', 'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20', 'area' => 'nullable|string|max:80', 'commission_pct' => 'nullable|numeric|min:0|max:100']);
        $password = Str::password(10, symbols: false);
        User::create($data + ['role' => 'partner', 'password' => $password]);
        return back()->with('ok', __('Partner added. Login: :email / password: :pw (share it privately; they can change it in their profile).', ['email' => $data['email'], 'pw' => $password]));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'partner', 404);
        $user->update($request->validate(['name' => 'required|string|max:120', 'company' => 'nullable|string|max:120', 'phone' => 'nullable|string|max:20',
            'area' => 'nullable|string|max:80', 'commission_pct' => 'nullable|numeric|min:0|max:100', 'active' => 'boolean']));
        return back()->with('ok', __('Saved.'));
    }

    public function markPaid(Deal $deal)
    {
        $deal->update(['partner_paid' => true]);
        return back()->with('ok', __('Marked as paid.'));
    }
}
