@extends('layouts.app')
@section('actions')<a href="{{ route('capture.extension') }}" class="btn"><x-icon name="download" :size="18"/>{{ __('Chrome extension') }}</a>@endsection
@section('content')
@php $types = \App\Models\Property::TYPES; @endphp
<section class="grid g4">
    <a href="?status=new" style="text-decoration:none"><x-kpi :label="__('To review')" :value="$counts['new'] ?? 0"/></a>
    <a href="?status=imported" style="text-decoration:none"><x-kpi :label="__('Added to inventory')" :value="$counts['imported'] ?? 0"/></a>
    <a href="?status=ignored" style="text-decoration:none"><x-kpi :label="__('Ignored')" :value="$counts['ignored'] ?? 0"/></a>
    <a href="{{ route('capture.extension') }}" style="text-decoration:none"><x-kpi :label="__('Captured this month')" :value="$sub['monthly_limit'] ? $sub['used'].' / '.$sub['monthly_limit'] : $sub['used']"/></a>
</section>
@unless($sub['allowed'])<div class="alert bad">{{ $sub['reason'] }}</div>@endunless
<form class="row" method="GET">
    <div class="tabs">@foreach(['new' => __('To review'), 'imported' => __('Added'), 'ignored' => __('Ignored'), 'all' => __('All')] as $k => $v)<a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $v }}</a>@endforeach</div>
    <input type="hidden" name="status" value="{{ $status }}">
    <input class="input" style="max-width:220px" name="q" value="{{ request('q') }}" placeholder="{{ __('Title, sector, dealer') }}" aria-label="{{ __('Search') }}">
    <select class="input" style="max-width:150px" name="portal" data-autosubmit aria-label="{{ __('Portal') }}"><option value="">{{ __('All portals') }}</option>@foreach($portals as $p)<option @selected(request('portal') === $p)>{{ $p }}</option>@endforeach</select>
    <select class="input" style="max-width:150px" name="type" data-autosubmit aria-label="{{ __('Type') }}"><option value="">{{ __('All types') }}</option>@foreach($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __($t) }}</option>@endforeach</select>
    <select class="input" style="max-width:130px" name="purpose" data-autosubmit aria-label="{{ __('Purpose') }}"><option value="">{{ __('Sale & rent') }}</option><option value="sale" @selected(request('purpose') === 'sale')>{{ __('Sale') }}</option><option value="rent" @selected(request('purpose') === 'rent')>{{ __('Rent') }}</option></select>
    <select class="input" style="max-width:150px" name="sort" data-autosubmit aria-label="{{ __('Sort') }}"><option value="recent">{{ __('Newest first') }}</option><option value="price" @selected(request('sort') === 'price')>{{ __('Lowest price') }}</option><option value="rate" @selected(request('sort') === 'rate')>{{ __('Lowest rate') }}</option></select>
    <x-check name="dropped" :label="__('Price dropped')" :checked="request()->boolean('dropped')"/>
    <button class="btn sm">{{ __('Filter') }}</button>
</form>

<form method="POST" action="{{ route('capture.bulk') }}" id="bulkForm">@csrf
<div class="row" style="margin-bottom:10px">
    <span class="small muted">{{ __('With selected:') }}</span>
    @if($status === 'ignored')<button class="btn sm" name="action" value="restore">{{ __('Move back to review') }}</button>@else<button class="btn sm" name="action" value="ignore">{{ __('Ignore') }}</button>@endif
    @if(auth()->user()->isOwner())<button class="btn sm ghost" name="action" value="delete" data-confirm="{{ __('Delete the selected listings?') }}">{{ __('Delete') }}</button>@endif
</div>
<div class="prop-grid">
    @forelse($items as $l)
        <article class="prop-card cap-card">
            <div class="ph">@if($l->image)<img src="{{ $l->image }}" alt="" loading="lazy" referrerpolicy="no-referrer">@endif
                <span class="chip">{{ $l->portal }}</span>
                <label class="cap-pick" title="{{ __('Select') }}"><input type="checkbox" name="ids[]" value="{{ $l->id }}" form="bulkForm" aria-label="{{ __('Select') }}"></label>
            </div>
            <div class="body">
                <span class="xs muted">{{ $l->property_type ? __($l->property_type) : __('Property') }} · {{ $l->purpose === 'rent' ? __('Rent') : __('Sale') }}@if($l->bhk) · {{ $l->bhk }} BHK @endif @if($l->times_seen > 1) · {{ __('seen :n times', ['n' => $l->times_seen]) }}@endif</span>
                <b>{{ \Illuminate\Support\Str::limit($l->title ?: __('Untitled listing'), 70) }}</b>
                <span class="small muted">{{ \Illuminate\Support\Str::limit($l->sector ?: $l->location ?: '—', 60) }}@if($l->area_text) · {{ $l->area_text }}@endif</span>
                @if($l->posted_by || $l->contact_name)<span class="xs">{{ trim($l->posted_by.($l->contact_name ? ': '.$l->contact_name : '')) }}@if($l->phones) · @if($showPhone)<a href="tel:{{ $l->phones[0] }}">{{ $l->phones[0] }}</a>@else<span class="muted">{{ __('phone hidden') }}</span>@endif @endif</span>@endif
                <div class="row between">
                    <span class="price">{{ $l->price ? \App\Support\Money::short($l->price) : ($l->price_text ?: '—') }}@if($l->previous_price && $l->price < $l->previous_price) <span class="chip ok" title="{{ __('Was :p', ['p' => \App\Support\Money::short($l->previous_price)]) }}">↓ {{ \App\Support\Money::short($l->previous_price - $l->price) }}</span>@endif</span>
                    @if($l->rate && $l->area_unit)<span class="xs muted">{{ \App\Support\Money::inr($l->rate) }}/{{ \App\Support\Area::label($l->area_unit) }}</span>@endif
                </div>
                <div class="row" style="gap:6px;margin-top:auto">
                    @if($l->status === 'imported' && $l->property_id)
                        <a class="btn sm primary" href="{{ route('properties.show', $l->property_id) }}">{{ __('Open in inventory') }}</a>
                    @else
                        <button class="btn sm primary" formaction="{{ route('capture.import', $l) }}" form="act{{ $l->id }}">{{ __('Add to inventory') }}</button>
                    @endif
                    @if(! $l->contact_id && ($l->contact_name || $l->phones))<button class="btn sm" form="act{{ $l->id }}" formaction="{{ route('capture.contact', $l) }}">{{ __('Save contact') }}</button>@endif
                    @if(\App\Support\Feature::on('competitors') && $l->rate)<button class="btn sm" form="act{{ $l->id }}" formaction="{{ route('capture.competitor', $l) }}" title="{{ __('Add to competitor tracker') }}">{{ __('Track rate') }}</button>@endif
                    @if($l->status === 'new')<button class="btn sm ghost" form="act{{ $l->id }}" formaction="{{ route('capture.status', $l) }}" name="status" value="ignored">{{ __('Ignore') }}</button>
                    @elseif($l->status === 'ignored')<button class="btn sm ghost" form="act{{ $l->id }}" formaction="{{ route('capture.status', $l) }}" name="status" value="new">{{ __('Restore') }}</button>@endif
                    <a class="btn sm ghost" href="{{ $l->url }}" target="_blank" rel="noopener noreferrer" title="{{ __('Open on the portal') }}"><x-icon name="external" :size="16"/></a>
                </div>
                <span class="xs muted">{{ __('Captured :t by :n', ['t' => $l->created_at->diffForHumans(), 'n' => $l->capturer?->name ?? '—']) }}</span>
            </div>
        </article>
    @empty
        <div class="card empty" style="grid-column:1/-1">
            <p>{{ __('Nothing here yet. Install the Chrome extension, open a search page on 99acres, MagicBricks or Housing.com, and click “Capture this page”.') }}</p>
            <a class="btn primary" href="{{ route('capture.extension') }}">{{ __('Get the extension') }}</a>
        </div>
    @endforelse
</div>
</form>
@foreach($items as $l)<form method="POST" id="act{{ $l->id }}" hidden>@csrf</form>@endforeach
{{ $items->links('partials.pagination') }}
<p class="xs muted">{{ __('The extension reads only what a portal page shows you. Use it within each portal’s terms, and check details with the owner before sharing a listing with clients.') }}</p>
@endsection
