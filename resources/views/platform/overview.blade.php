@extends('layouts.app')
@section('actions')<a href="{{ route('platform.tenants.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add broker') }}</a>@endsection
@section('content')
<section class="grid g4">
    <x-kpi :label="__('Brokers')" :value="$total" :note="__(':a active · :t on trial', ['a' => $counts['active'] ?? 0, 't' => $counts['trial'] ?? 0])"/>
    <x-kpi :label="__('Monthly recurring revenue')" :value="\App\Support\Money::inr($mrr)" :note="__('before GST')"/>
    <x-kpi :label="__('Collected this month')" :value="\App\Support\Money::inr($thisMonth)"/>
    <x-kpi :label="__('Collected this year')" :value="\App\Support\Money::inr($thisYear)" :note="__(':e expired · :g in grace', ['e' => $counts['expired'] ?? 0, 'g' => $counts['grace'] ?? 0])"/>
</section>
<section class="grid g2">
    <div class="card flush"><div class="card-head"><h2>{{ __('Ending soon') }}</h2><a class="small" href="{{ route('platform.tenants') }}">{{ __('All brokers') }}</a></div>
        @forelse($expiring as $t)
            <a class="list-row" href="{{ route('platform.tenants.show', $t) }}" style="text-decoration:none;color:inherit"><div class="grow"><b>{{ $t->name }}</b><div class="xs muted">{{ $t->plan?->name ?? '—' }} · {{ $t->phone }}</div></div>
                <span class="small">{{ $t->daysLeft() < 0 ? __('ended :n days ago', ['n' => abs($t->daysLeft())]) : __(':n days left', ['n' => $t->daysLeft()]) }}</span>@include('platform._state')</a>
        @empty<div class="list-row muted small">{{ __('Nobody ends in the next 7 days.') }}</div>@endforelse
    </div>
    <div class="card flush"><div class="card-head"><h2>{{ __('Latest payments') }}</h2><a class="small" href="{{ route('platform.payments') }}">{{ __('All payments') }}</a></div>
        @forelse($recentPayments as $p)
            <div class="list-row"><div class="grow"><b>{{ $p->tenant?->name }}</b><div class="xs muted">{{ $p->plan?->name }} · {{ __(ucfirst($p->cycle)) }} · {{ strtoupper($p->method) }}</div></div><b>{{ \App\Support\Money::inr($p->total) }}</b><span class="xs muted">{{ $p->paid_at?->format('d M') }}</span></div>
        @empty<div class="list-row muted small">{{ __('No payments yet.') }}</div>@endforelse
    </div>
</section>
<section class="card flush"><div class="card-head"><h2>{{ __('Newest brokers') }}</h2></div>
    @foreach($newest as $t)
        <a class="list-row" href="{{ route('platform.tenants.show', $t) }}" style="text-decoration:none;color:inherit"><div class="grow"><b>{{ $t->name }}</b><div class="xs muted">{{ $t->owner_name }} · {{ $t->city }} · {{ __('joined :d', ['d' => $t->created_at->format('d M Y')]) }}</div></div><span class="small">{{ $t->plan?->name }}</span>@include('platform._state')</a>
    @endforeach
</section>
@endsection
