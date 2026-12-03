@extends('site.layout', ['seoTitle' => (isset($areaPage) ? __('Properties in :s', ['s' => $areaPage]) : __('Properties for sale and rent')).' · '.\App\Models\Setting::get('business_name', 'NOOR Property'), 'seoDesc' => isset($areaPage) ? __('Plots, floors and flats in :s, :c. Rates per square yard, photos and site visits.', ['s' => $areaPage, 'c' => \App\Models\Setting::get('business_city', 'New Chandigarh')]) : null])
@section('content')
<main class="site-wrap stack" style="gap:20px">
    <h1 class="serif" style="font-size:clamp(26px,4vw,38px)">{{ isset($areaPage) ? __('Properties in :s', ['s' => $areaPage]) : __('Properties') }}</h1>
    @unless(isset($areaPage))
    <form class="search-panel" style="border:1px solid var(--border)">
        <label class="field"><span>{{ __('Search') }}</span><input name="q" value="{{ request('q') }}"></label>
        <label class="field"><span>{{ __('Type') }}</span><select name="type"><option value="">{{ __('Any') }}</option>@foreach(\App\Models\Property::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __($t) }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Sector') }}</span><select name="sector"><option value="">{{ __('Any') }}</option>@foreach($sectors as $s)<option @selected(request('sector') === $s)>{{ $s }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('For') }}</span><select name="purpose"><option value="">{{ __('Sale & rent') }}</option><option value="sale" @selected(request('purpose') === 'sale')>{{ __('Sale') }}</option><option value="rent" @selected(request('purpose') === 'rent')>{{ __('Rent') }}</option></select></label>
        <div class="field"><span>&nbsp;</span><button class="btn primary">{{ __('Search') }}</button></div>
    </form>
    @endunless
    <div class="prop-grid">@forelse($props as $p)@include('site.card')@empty<p class="muted">{{ __('No properties match. Try fewer filters, or send us your requirement.') }}</p>@endforelse</div>
    {{ $props->links('partials.pagination') }}
</main>
@endsection
