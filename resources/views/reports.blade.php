@extends('layouts.app')
@section('actions')
<form class="row" method="GET"><input class="input" type="date" name="from" value="{{ $from->toDateString() }}" aria-label="{{ __('From') }}"><input class="input" type="date" name="to" value="{{ $to->toDateString() }}" aria-label="{{ __('To') }}"><button class="btn">{{ __('Apply') }}</button></form>
@endsection
@section('content')
<section class="grid g4">
    <x-kpi :label="__('Leads in period')" :value="$total"/>
    <x-kpi :label="__('Booked')" :value="$won" :note="$total ? __(':p% conversion', ['p' => round($won * 100 / $total, 1)]) : null"/>
    <x-kpi :label="__('Deals this year')" :value="$months->sum('deals')"/>
    <x-kpi :label="__('Commission (12 months)')" :value="\App\Support\Money::short($months->sum('commission'))"/>
</section>
<div class="grid g2">
    <section class="card">
        <h2 style="margin-bottom:10px">{{ __('Which source brings buyers who book') }}</h2>
        @php $smax = max(1, $bySource->max('n') ?? 1); @endphp
        <div class="hbars">@foreach($bySource->sortByDesc('n') as $s)<div class="r"><span>{{ __($s->source) }}</span><div class="bar"><span style="width:{{ $s->n / $smax * 100 }}%"></span></div><b class="num">{{ $s->n }}<span class="xs muted"> / {{ $s->won }}</span></b></div>@endforeach</div>
        <p class="xs muted">{{ __('Leads / booked') }}</p>
    </section>
    <section class="card">
        <h2 style="margin-bottom:10px">{{ __('Leads and deals by month') }}</h2>
        @php $lmax = max(1, $months->max('leads')); @endphp
        <div class="vbars">@foreach($months as $m)<div class="b"><span style="height:{{ max(3, $m['leads'] / $lmax * 100) }}%" title="{{ $m['leads'] }} {{ __('leads') }}, {{ $m['deals'] }} {{ __('deals') }}"></span>{{ $m['label'] }}</div>@endforeach</div>
    </section>
</div>
<section class="card flush">
    <div class="card-head"><h2>{{ __('Staff performance') }}</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>{{ __('Staff') }}</th><th class="num">{{ __('Calls logged') }}</th><th class="num">{{ __('Visits done') }}</th><th class="num">{{ __('Deals') }}</th><th class="num">{{ __('Overdue follow-ups') }}</th></tr></thead>
        <tbody>@foreach($staff as $s)<tr><td><b>{{ $s->user->name }}</b> <span class="xs muted">{{ __($s->user->role) }}</span></td><td class="num">{{ $s->calls }}</td><td class="num">{{ $s->visits }}</td><td class="num">{{ $s->deals }}</td><td class="num" style="{{ $s->missed ? 'color:#B42318;font-weight:700' : '' }}">{{ $s->missed }}</td></tr>@endforeach</tbody>
    </table></div>
</section>
<div class="grid g2">
    <section class="card"><h2 style="margin-bottom:10px">{{ __('Pipeline by stage') }}</h2>@foreach(\App\Models\Lead::STAGES as $st)<div class="row between small" style="padding:4px 0"><span>{{ __($st) }}</span><b>{{ $byStage[$st] ?? 0 }}</b></div>@endforeach</section>
    <section class="card"><h2 style="margin-bottom:10px">{{ __('Why leads were lost') }}</h2>@forelse($lostReasons as $r => $n)<div class="row between small" style="padding:4px 0"><span>{{ $r }}</span><b>{{ $n }}</b></div>@empty<p class="small muted">{{ __('No lost reasons recorded.') }}</p>@endforelse</section>
</div>
@endsection
