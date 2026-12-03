@extends('layouts.app')
@section('actions')@unless(auth()->user()->isPartner())<a href="{{ route('properties.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add property') }}</a>@endunless @endsection
@section('content')
@unless(auth()->user()->isPartner())
<section class="grid g4">
    @foreach(['available' => __('Available'), 'hold' => __('On hold'), 'sold' => __('Sold'), 'rented' => __('Rented')] as $k => $v)
        <a href="?status={{ $k }}" style="text-decoration:none"><x-kpi :label="$v" :value="$counts[$k] ?? 0"/></a>
    @endforeach
</section>
@endunless
<form class="row" method="GET">
    <input class="input" style="max-width:220px" name="q" value="{{ request('q') }}" placeholder="{{ __('Title, code or sector') }}" aria-label="{{ __('Search') }}">
    <select class="input" style="max-width:150px" name="type" data-autosubmit aria-label="{{ __('Type') }}"><option value="">{{ __('All types') }}</option>@foreach(\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __($t) }}</option>@endforeach</select>
    <select class="input" style="max-width:150px" name="sector" data-autosubmit aria-label="{{ __('Sector') }}"><option value="">{{ __('All sectors') }}</option>@foreach($sectors as $s)<option @selected(request('sector') === $s)>{{ $s }}</option>@endforeach</select>
    <select class="input" style="max-width:130px" name="purpose" data-autosubmit aria-label="{{ __('Purpose') }}"><option value="">{{ __('Sale & rent') }}</option><option value="sale" @selected(request('purpose') === 'sale')>{{ __('Sale') }}</option><option value="rent" @selected(request('purpose') === 'rent')>{{ __('Rent') }}</option></select>
    <input class="input" style="max-width:160px" type="number" name="max" value="{{ request('max') }}" placeholder="{{ __('Max price ₹') }}" aria-label="{{ __('Max price') }}">
    <button class="btn sm">{{ __('Filter') }}</button>
</form>
<div class="prop-grid">
    @forelse($props as $p)
        <a class="prop-card" href="{{ route('properties.show', $p) }}">
            <div class="ph">@if($p->images->first())<img src="{{ $p->images->first()->thumbUrl() }}" alt="{{ $p->images->first()->alt }}" loading="lazy">@endif<span class="chip {{ $p->status === 'available' ? 'ok' : ($p->status === 'sold' ? 'bad' : 'wait') }}">{{ __($p->status) }}</span></div>
            <div class="body">
                <span class="xs muted">{{ $p->code }} · {{ __($p->type) }} · {{ $p->purpose === 'rent' ? __('Rent') : __('Sale') }}</span>
                <b>{{ \Illuminate\Support\Str::limit($p->title, 52) }}</b>
                <span class="small muted">{{ trim($p->sector.', '.$p->city, ', ') }} · {{ $p->areaLabel() }}</span>
                <div class="row between" style="margin-top:auto"><span class="price">{{ \App\Support\Money::short($p->total_price) }}</span>@if($p->rate)<span class="xs muted">{{ \App\Support\Money::inr($p->rate) }}/{{ \App\Support\Area::label($p->area_unit) }}</span>@endif</div>
            </div>
        </a>
    @empty
        <div class="card empty" style="grid-column:1/-1">{{ __('No properties yet.') }}</div>
    @endforelse
</div>
{{ $props->links('partials.pagination') }}
@endsection
