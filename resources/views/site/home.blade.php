@extends('site.layout', ['seoTitle' => \App\Models\Setting::get('business_name', 'NOOR Property').' – '.__('Plots, flats and floors in :city', ['city' => \App\Models\Setting::get('business_city', 'New Chandigarh')])])
@section('content')
@php $hi = app()->getLocale() === 'hi'; $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d); @endphp
<main class="site-wrap stack" style="gap:28px">
    <section class="hero">
        <span class="chip" style="align-self:flex-start;background:rgba(255,255,255,.15);color:#fff">{{ $S('business_city', 'New Chandigarh') }}</span>
        <h1>{{ ($hi ? $S('site_tagline_hi') : $S('site_tagline')) ?: __('Find the right plot, floor or flat in :city', ['city' => $S('business_city', 'New Chandigarh')]) }}</h1>
        <p style="margin:0;opacity:.9;max-width:640px">{{ __('Verified listings, honest prices per square yard, and site visits at your convenience.') }}</p>
        <form class="search-panel" action="{{ route('public.listings') }}">
            <label class="field"><span>{{ __('Type') }}</span><select name="type"><option value="">{{ __('Any') }}</option>@foreach(\App\Models\Property::TYPES as $t)<option value="{{ $t }}">{{ __($t) }}</option>@endforeach</select></label>
            <label class="field"><span>{{ __('Sector') }}</span><select name="sector"><option value="">{{ __('Any') }}</option>@foreach($sectors as $s)<option>{{ $s->sector }}</option>@endforeach</select></label>
            <label class="field"><span>{{ __('Budget up to') }}</span><select name="max"><option value="">{{ __('Any') }}</option>@foreach([2500000 => '25 L', 5000000 => '50 L', 7500000 => '75 L', 10000000 => '1 Cr', 20000000 => '2 Cr', 50000000 => '5 Cr'] as $v => $l)<option value="{{ $v }}">₹ {{ $l }}</option>@endforeach</select></label>
            <div class="field"><span>&nbsp;</span><button class="btn primary">{{ __('Search') }}</button></div>
        </form>
    </section>

    <section>
        <div class="row between" style="margin-bottom:14px"><h2 class="serif" style="font-size:26px">{{ __('Latest properties') }}</h2><a href="{{ route('public.listings') }}" style="font-weight:600">{{ __('View all') }}</a></div>
        <div class="prop-grid">@forelse($featured as $p)@include('site.card')@empty<p class="muted">{{ __('New listings coming soon.') }}</p>@endforelse</div>
    </section>

    @if($sectors->count())
    <section>
        <h2 class="serif" style="font-size:24px;margin-bottom:12px">{{ __('Browse by area') }}</h2>
        <div class="row">@foreach($sectors as $s)<a class="btn" href="{{ route('public.area', $s->sector) }}">{{ $s->sector }} <span class="chip grey">{{ $s->n }}</span></a>@endforeach</div>
    </section>
    @endif

    <section class="grid g3">
        @foreach([[__('Price per square yard, clearly'), __('Every listing shows the rate and the total, including extras, so there are no surprises.')], [__('Site visits on your schedule'), __('Tell us a time on WhatsApp and we will show you the property.')], [__('Paperwork help'), __('From token to registry, we track every document and payment with you.')]] as [$h, $t])
            <div class="card"><h3 style="margin-bottom:6px">{{ $h }}</h3><p class="small muted" style="margin:0">{{ $t }}</p></div>
        @endforeach
    </section>

    <section class="card" id="enquiry">
        <h2 class="serif" style="font-size:24px;margin-bottom:6px">{{ __('Tell us what you are looking for') }}</h2>
        @include('site.enquiry', ['property' => null])
    </section>
</main>
@push('head')<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'RealEstateAgent', 'name' => $S('business_name', 'NOOR Property'), 'telephone' => $S('business_phone'), 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $S('business_address'), 'addressLocality' => $S('business_city'), 'addressRegion' => 'Punjab', 'addressCountry' => 'IN'], 'url' => url('/')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>@endpush
@endsection
