@extends('layouts.app')
@section('content')
<form action="{{ route('search') }}" class="search" role="search" style="max-width:520px"><x-icon name="search" :size="16"/><input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search leads, phone, property') }}" aria-label="{{ __('Search') }}" autofocus></form>
<div class="grid g2">
    <section class="card flush"><div class="card-head"><h2>{{ __('Leads') }} ({{ $leads->count() }})</h2></div>
        @forelse($leads as $l)<a class="list-row" href="{{ route('leads.show', $l) }}" style="text-decoration:none"><div class="grow"><div class="title">{{ $l->name }}</div><div class="small muted">{{ $l->phone }} · {{ __($l->stage) }}</div></div><x-stage-chip :lead="$l"/></a>@empty<div class="empty">{{ __('No leads found.') }}</div>@endforelse
    </section>
    <section class="card flush"><div class="card-head"><h2>{{ __('Properties') }} ({{ $props->count() }})</h2></div>
        @forelse($props as $p)<a class="list-row" href="{{ route('properties.show', $p) }}" style="text-decoration:none"><div class="grow"><div class="title">{{ $p->title }}</div><div class="small muted">{{ $p->code }} · {{ $p->sector }} · {{ \App\Support\Money::short($p->total_price) }}</div></div><span class="chip grey">{{ __($p->status) }}</span></a>@empty<div class="empty">{{ __('No properties found.') }}</div>@endforelse
    </section>
</div>
@endsection
