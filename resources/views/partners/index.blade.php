@extends('layouts.app')
@section('actions')<a href="#add" data-open="partner-dlg" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add partner') }}</a>@endsection
@section('content')
<p class="muted small" style="margin:0">{{ __('Sub-brokers who bring buyers. Every lead is tagged to its partner and commission is tracked per deal.') }}</p>
<section class="grid g4">
    <x-kpi :label="__('Active partners')" :value="$partners->where('user.active', true)->count()"/>
    <x-kpi :label="__('Leads from partners this month')" :value="$partners->sum('leads')" :note="__(':p% of all leads', ['p' => $leadShare])"/>
    <x-kpi :label="__('Deals closed')" :value="$partners->sum('deals')"/>
    <x-kpi :label="__('Commission payable')" :value="\App\Support\Money::short($partners->sum('payable'))"/>
</section>
<div class="cols">
    <div class="col-main">
        <div class="card flush"><div class="table-wrap"><table class="table">
            <thead><tr><th>{{ __('Partner') }}</th><th>{{ __('Area') }}</th><th class="num">{{ __('Leads (month)') }}</th><th class="num">{{ __('Visits') }}</th><th class="num">{{ __('Deals') }}</th><th class="num">{{ __('Share') }}</th><th class="num">{{ __('Payable') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($partners as $p)
                <tr><td><b>{{ $p->user->company ?: $p->user->name }}</b><div class="xs muted">{{ $p->user->name }} · {{ $p->user->phone }}</div></td><td>{{ $p->user->area ?: '—' }}</td>
                    <td class="num">{{ $p->leads }}</td><td class="num">{{ $p->visits }}</td><td class="num">{{ $p->deals }}</td><td class="num">{{ $p->user->commission_pct ? $p->user->commission_pct.'%' : '—' }}</td>
                    <td class="num"><b>{{ \App\Support\Money::inr($p->payable) }}</b></td>
                    <td><span class="chip {{ $p->user->active ? 'ok' : 'grey' }}">{{ $p->user->active ? __('Active') : __('Off') }}</span></td></tr>
            @empty
                <tr><td colspan="8" class="empty">{{ __('No partners yet.') }}</td></tr>
            @endforelse
            </tbody></table></div></div>
    </div>
    <div class="col-side">
        <section class="dark-card">
            <h2 style="margin-bottom:8px">{{ __('Unpaid partner commission') }}</h2>
            @forelse($unpaid as $d)
                <div class="row between small" style="padding:8px 0;border-top:1px solid rgba(255,255,255,.2);flex-wrap:nowrap">
                    <span>{{ $d->partner?->company ?: $d->partner?->name }} · {{ $d->client_name }}</span>
                    <span class="row" style="flex-wrap:nowrap"><b>{{ \App\Support\Money::inr($d->partnerPayable()) }}</b>
                    <form method="POST" action="{{ route('partners.paid', $d) }}">@csrf<button class="chip ok" style="border:0;cursor:pointer" data-confirm="{{ __('Mark this payout as paid?') }}">{{ __('Paid') }}</button></form></span>
                </div>
            @empty
                <p class="small muted">{{ __('Nothing pending.') }}</p>
            @endforelse
        </section>
        <section class="card small">
            <h2 style="margin-bottom:6px">{{ __('Partner login') }}</h2>
            <ul style="margin:0;padding-left:18px" class="muted">
                <li>{{ __('Partners add leads and see only their own leads and available stock.') }}</li>
                <li>{{ __('Owner phone numbers and other partners\' leads stay hidden.') }}</li>
                <li>{{ __('Duplicate check by phone: the first person to add a lead keeps it.') }}</li>
            </ul>
        </section>
    </div>
</div>
<dialog id="partner-dlg"><form class="dlg stack" method="POST" action="{{ route('partners.store') }}">@csrf
    <h2>{{ __('Add channel partner') }}</h2>
    <div class="grid g2">
        <x-field name="company" :label="__('Firm name')"/>
        <x-field name="name" :label="__('Contact person')" required/>
        <x-field name="email" type="email" :label="__('Login email')" required/>
        <x-field name="phone" type="tel" :label="__('Phone')"/>
        <x-field name="area" :label="__('Area')"/>
        <x-field name="commission_pct" type="number" step="any" :label="__('Commission % of deal value')"/>
    </div>
    <p class="xs muted" style="margin:0">{{ __('A password is created and shown once. Share it privately.') }}</p>
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Add partner') }}</button></div>
</form></dialog>
@endsection
