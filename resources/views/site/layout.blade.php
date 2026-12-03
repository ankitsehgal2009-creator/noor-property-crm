@php
    $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d);
    $biz = $S('business_name', 'NOOR Property'); $logo = $S('logo'); $hi = app()->getLocale() === 'hi';
    $wa = $S('business_whatsapp') ?: $S('business_phone');
    $accent = $S('theme_public_site') ? (\App\Support\Theme::ACCENTS[$S('accent_default', 'orange')] ?? \App\Support\Theme::ACCENTS['orange']) : \App\Support\Theme::ACCENTS['orange'];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent:{{ $accent['c'] }};--accent-bright:{{ $accent['bright'] }};--accent-soft:{{ $accent['soft'] }};--accent-ink:{{ $accent['ink'] }};--ink:#1E1B18;--muted:#5E5852;--surface:#fff;--input:#fff;--border:#EAE5DA;--radius:16px;--shadow:0 6px 18px rgba(70,55,40,.08);--bg:#FBFAF6">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $seoTitle ?? $biz }}</title>
<meta name="description" content="{{ $seoDesc ?? ($hi ? $S('site_tagline_hi') : $S('site_tagline')) ?? $biz }}">
<link rel="canonical" href="{{ $canonical ?? url()->current() }}">
<link rel="alternate" hreflang="en" href="{{ url()->current() }}"><link rel="alternate" hreflang="hi" href="{{ url()->current() }}">
<meta property="og:title" content="{{ $seoTitle ?? $biz }}"><meta property="og:description" content="{{ $seoDesc ?? '' }}"><meta property="og:type" content="website">
@isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
@if($S('gsc_verification'))<meta name="google-site-verification" content="{{ $S('gsc_verification') }}">@endif
@isset($noindex)<meta name="robots" content="noindex">@endisset
<link rel="icon" href="{{ $logo ? asset('storage/'.$logo) : asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
@stack('head')
@if($S('google_analytics_id'))<script async src="https://www.googletagmanager.com/gtag/js?id={{ $S('google_analytics_id') }}"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json($S('google_analytics_id')));</script>@endif
</head>
<body class="site">
<header class="site-head">
    <a href="{{ route('public.home') }}" class="brand" style="padding:0;color:inherit">
        <span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($biz, 0, 1) }}@endif</span>
        <div><b class="serif" style="font-size:20px;letter-spacing:0">{{ $biz }}</b>@if($S('rera_number'))<span>RERA {{ $S('rera_number') }}</span>@endif</div>
    </a>
    <nav aria-label="{{ __('Site menu') }}">
        <a href="{{ route('public.listings') }}">{{ __('Properties') }}</a>
        <a href="{{ route('public.about') }}">{{ __('About') }}</a>
        <span class="seg"><a href="{{ route('locale', 'en') }}" class="{{ $hi ? '' : 'on' }}">EN</a><a href="{{ route('locale', 'hi') }}" class="{{ $hi ? 'on' : '' }}">हिन्दी</a></span>
        @if($S('business_phone'))<a href="tel:{{ $S('business_phone') }}" class="btn primary" aria-label="{{ __('Call') }}"><x-icon name="phone" :size="18"/><span class="call-txt">{{ $S('business_phone') }}</span></a>@endif
    </nav>
</header>
@if(session('ok'))<div class="alert ok" style="margin:12px auto;max-width:1200px">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="alert bad" style="margin:12px auto;max-width:1200px">{{ $errors->first() }}</div>@endif
@yield('content')
<footer class="site-foot">
    <div style="max-width:1200px;margin:0 auto;display:flex;flex-wrap:wrap;gap:20px;justify-content:space-between">
        <div><b class="serif" style="font-size:18px">{{ $biz }}</b><div>{{ $S('business_address') }}</div><div>{{ $S('business_phone') }} · {{ $S('business_email') }}</div></div>
        <div class="row">@foreach(['site_instagram' => 'Instagram', 'site_facebook' => 'Facebook', 'site_youtube' => 'YouTube'] as $k => $n)@if($S($k))<a href="{{ $S($k) }}" target="_blank" rel="noopener">{{ $n }}</a>@endif @endforeach<a href="{{ route('public.privacy') }}">{{ __('Privacy') }}</a><a href="{{ route('login') }}">{{ __('Staff login') }}</a></div>
    </div>
    <div style="max-width:1200px;margin:16px auto 0;font-size:12px;opacity:.75">© {{ date('Y') }} {{ $biz }} · {{ __('Prices and availability can change. Please confirm before booking.') }} · {{ __('Designed & Developed By') }} Er. Ankit Sehgal</div>
</footer>
@if($wa)<a class="wa-float" href="{{ \App\Services\WhatsAppService::link($wa, __('Hello, I want to know about properties.')) }}" target="_blank" rel="noopener" aria-label="WhatsApp"><x-icon name="whatsapp" :size="28"/></a>@endif
<script src="{{ asset('js/app.js') }}?v={{ \App\Support\Version::current() }}" defer></script>
@stack('scripts')
</body>
</html>
