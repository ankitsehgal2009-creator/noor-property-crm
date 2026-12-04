@extends('platform-site.layout')
@section('content')
@php $P = fn($k, $d = null) => \App\Models\Setting::platform($k, $d);
    $points = array_filter(array_map('trim', explode("\n", (string) $P('platform_landing_points')))) ?: [__('Leads, follow-ups and site visits in one place'), __('Inventory with rate × area pricing and watermarked photos'), __('WhatsApp, Meta ads and auto-posting'), __('Your website on WordPress / Divi, always in sync'), __('Hindi and English, phone and desktop'), __('AI help with messages and descriptions')]; @endphp
<section class="hero">
    <h1>{{ $P('platform_landing_title') ?: __('The CRM made for Indian property brokers') }}</h1>
    <p style="max-width:640px;opacity:.9;margin:0">{{ $P('platform_landing_text') ?: __('Never miss a follow-up, match buyers to the right property in seconds, and run your website, WhatsApp and ads from one app.') }}</p>
    <div class="row">@if($P('platform_signup', true))<a class="btn primary" href="{{ route('signup') }}">{{ __('Start free trial') }}</a>@endif<a class="btn" href="{{ route('pricing') }}" style="background:#fff;color:#1E1B18">{{ __('See prices') }}</a></div>
</section>
<section class="grid g3">@foreach($points as $pt)<div class="card"><b>✓</b> {{ $pt }}</div>@endforeach</section>
<h2>{{ __('Plans') }}</h2>
@include('platform-site._plans')
@endsection
