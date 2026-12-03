@extends('site.layout', ['seoTitle' => __('About').' · '.\App\Models\Setting::get('business_name', 'NOOR Property')])
@section('content')
@php $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d); $hi = app()->getLocale() === 'hi'; @endphp
<main class="site-wrap stack" style="max-width:860px">
    <h1 class="serif" style="font-size:36px">{{ __('About') }} {{ $S('business_name', 'NOOR Property') }}</h1>
    <div class="card" style="white-space:pre-line">{{ ($hi ? $S('site_about_hi') : $S('site_about')) ?: __('We are a property consultancy in :city helping families and investors find plots, floors, flats and commercial spaces.', ['city' => $S('business_city', 'New Chandigarh')]) }}</div>
    <div class="card"><b>{{ __('Contact') }}</b><div>{{ $S('business_address') }}</div><div><a href="tel:{{ $S('business_phone') }}">{{ $S('business_phone') }}</a> · {{ $S('business_email') }}</div>@if($S('rera_number'))<div>RERA: {{ $S('rera_number') }}</div>@endif</div>
</main>
@endsection
