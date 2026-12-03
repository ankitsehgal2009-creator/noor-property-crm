@extends('layouts.app')
@section('actions')<span class="chip" style="background:var(--aside);color:var(--aside-ink)">{{ __('Owner only') }}</span>@endsection
@section('content')
@php $S = fn($v) => \App\Support\Money::short($v); @endphp
<section class="grid g4">
    <x-kpi :label="__('Commission this month')" :value="$S($revenue)" :note="$revenueLast ? __(':p% vs last month', ['p' => round(($revenue - $revenueLast) * 100 / max(1, $revenueLast))]) : null"/>
    <x-kpi :label="__('Pipeline value')" :value="$S($pipeline)" :note="__(':n deals open', ['n' => $openDeals])"/>
    <x-kpi :label="__('Lead to booking')" :value="$conversion.'%'" :note="__('last 90 days')"/>
    <x-kpi :label="__('Commission pending')" :value="$S($commissionPending)"/>
</section>
<div class="cols">
    <div class="col-main">
        <section class="card">
            <div class="card-head"><div><h2>{{ __('Rate trends') }}</h2><div class="xs muted">{{ __('Average asking rate per unit, from your own listings and price changes') }}</div></div>
                <form><select name="type" class="input" data-autosubmit aria-label="{{ __('Type') }}">@foreach(\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected($type === $t)>{{ __($t) }}</option>@endforeach</select></form></div>
            @if(empty($trend))
                <div class="empty">{{ __('Add a few properties of this type with sectors and rates to see trends.') }}</div>
            @else
                @php
                    $all = collect($trend)->flatten()->filter(); $lo = $all->min() ?: 0; $hi = $all->max() ?: 1; $span = max(1, $hi - $lo);
                    $colors = ['#E8792B', '#2F5FC4', '#5E9E2A', '#D93C6A']; $i = 0;
                @endphp
                <svg viewBox="0 0 640 200" width="100%" height="200" role="img" aria-label="{{ __('Rate trends by sector') }}">
                    @foreach([20, 70, 120, 170] as $y)<line x1="40" y1="{{ $y }}" x2="640" y2="{{ $y }}" stroke="var(--border)"/>@endforeach
                    <text x="0" y="24" font-size="11" fill="currentColor" opacity=".6">{{ $S($hi) }}</text><text x="0" y="174" font-size="11" fill="currentColor" opacity=".6">{{ $S($lo) }}</text>
                    @foreach($trend as $sector => $vals)
                        @php $pts = collect($vals)->map(fn($v, $k) => (50 + $k * 52).','.($v ? 170 - ($v - $lo) / $span * 150 : 170))->implode(' '); @endphp
                        <polyline points="{{ $pts }}" fill="none" stroke="{{ $colors[$i % 4] }}" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" @if($i === 2) stroke-dasharray="6 5" @endif/>
                        @php $i++; @endphp
                    @endforeach
                    @foreach(range(11, 0) as $k => $m)@if($k % 3 === 0)<text x="{{ 44 + $k * 52 }}" y="194" font-size="11" fill="currentColor" opacity=".6">{{ now()->subMonths($m)->format('M') }}</text>@endif @endforeach
                </svg>
                <div class="row small">@php $i = 0; @endphp @foreach($trend as $sector => $vals)<span><span style="display:inline-block;width:14px;height:3px;background:{{ $colors[$i++ % 4] }};vertical-align:middle;margin-right:6px"></span>{{ $sector }}</span>@endforeach</div>
            @endif
        </section>
        <section class="card">
            <div class="card-head"><div><h2>{{ __('Competitor tracker') }}</h2><div class="xs muted">{{ __('Listings you add by hand or from portals. No scraping.') }}</div></div><a href="#comp" data-open="comp-dlg" class="btn sm">{{ __('+ Add listing') }}</a></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>{{ __('Broker') }}</th><th class="num">{{ __('Listings') }}</th><th class="num">{{ __('Avg rate') }}</th><th class="num">{{ __('vs yours') }}</th><th>{{ __('Last seen') }}</th></tr></thead>
                <tbody>@forelse($comps as $c)@php $d = $myAvg && $c->avg_rate ? round(($c->avg_rate - $myAvg) * 100 / $myAvg) : null; @endphp<tr><td><b>{{ $c->competitor }}</b></td><td class="num">{{ $c->listings }}</td><td class="num">{{ $c->avg_rate ? \App\Support\Money::inr($c->avg_rate) : '—' }}</td><td class="num">@if($d !== null)<span class="chip {{ $d > 0 ? 'hot' : 'ok' }}">{{ $d > 0 ? '+' : '' }}{{ $d }}%</span>@else — @endif</td><td class="muted">{{ $c->last_seen ? \Carbon\Carbon::parse($c->last_seen)->format('d M') : '—' }}</td></tr>@empty<tr><td colspan="5" class="empty">{{ __('No competitor listings yet.') }}</td></tr>@endforelse</tbody>
            </table></div>
            @if($listings->count())
            <details style="margin-top:10px"><summary class="small" style="cursor:pointer">{{ __('All entries') }}</summary>
                @foreach($listings as $l)<div class="row between small" style="padding:6px 0;border-top:1px solid var(--border)"><span>{{ $l->competitor }} · {{ __($l->property_type) }} · {{ $l->sector }} · {{ $l->rate ? \App\Support\Money::inr($l->rate) : '' }} {{ $l->note ? '· '.$l->note : '' }}</span><form method="POST" action="{{ route('owner.competitors.destroy', $l) }}">@csrf @method('DELETE')<button class="btn sm ghost" aria-label="{{ __('Delete') }}">×</button></form></div>@endforeach
            </details>
            @endif
        </section>
    </div>
    <div class="col-side">
        <section class="dark-card">
            <div class="xs" style="letter-spacing:.06em;font-weight:700;opacity:.85">{{ __('DAILY DIGEST · PREVIEW') }}</div>
            <h2 style="margin:4px 0 12px">{{ __('Good morning, :name', ['name' => explode(' ', auth()->user()->name)[0]]) }}</h2>
            @foreach(['yesterday' => __('YESTERDAY'), 'needs_you' => __('NEEDS YOU'), 'today' => __('TODAY')] as $k => $label)
                @if($digest[$k])<div style="background:rgba(255,255,255,.12);border-radius:14px;padding:12px;margin-bottom:10px"><div class="xs" style="font-weight:800;color:var(--accent-bright);margin-bottom:4px">{{ $label }}</div>@foreach($digest[$k] as $line)<div class="small" style="padding:2px 0">{{ $line }}</div>@endforeach</div>@endif
            @endforeach
            <form method="POST" action="{{ route('owner.digest') }}">@csrf<button class="btn block" style="background:var(--accent-bright);border-color:transparent;color:#1E1B18">{{ __('Send digest now') }}</button></form>
            <p class="xs muted" style="margin:8px 0 0">{{ __('Sent automatically every morning. Change in Settings → Reminders & digest.') }}</p>
        </section>
        <section class="card">
            <h2 style="margin-bottom:8px">{{ __('Client payments due (14 days)') }}</h2>
            @forelse($paymentsDue as $p)<div class="row between small" style="padding:6px 0;border-top:1px solid var(--border)"><a href="{{ route('deals.show', $p->deal_id) }}">{{ $p->deal?->client_name }} · {{ $p->label }}</a><b>{{ \App\Support\Money::inr($p->amount) }}</b></div>@empty<p class="small muted">{{ __('Nothing due.') }}</p>@endforelse
        </section>
    </div>
</div>
<dialog id="comp-dlg"><form class="dlg stack" method="POST" action="{{ route('owner.competitors.store') }}">@csrf
    <h2>{{ __('Add competitor listing') }}</h2>
    <div class="grid g2">
        <x-field name="competitor" :label="__('Broker / developer')" required/>
        <x-field name="property_type" :label="__('Type')" :options="collect(\App\Models\Property::TYPES)->mapWithKeys(fn($t) => [$t => __($t)])"/>
        <x-field name="sector" :label="__('Sector')"/>
        <x-field name="rate" type="number" step="any" :label="__('Rate (₹ per unit)')"/>
        <x-field name="area" type="number" step="any" :label="__('Area')"/>
        <x-field name="seen_on" type="date" :label="__('Seen on')" :value="today()->toDateString()"/>
        <x-field name="source" :label="__('Where (portal / link)')"/>
        <x-field name="note" :label="__('Note')"/>
    </div>
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Add') }}</button></div>
</form></dialog>
@endsection
