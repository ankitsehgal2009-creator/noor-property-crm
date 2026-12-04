@php
    $P = fn($k, $d = null) => \App\Models\Setting::platform($k, $d);
    $name = $P('platform_name', 'NOOR Property CRM'); $logo = $P('platform_logo');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent:#C2560E;--accent-bright:#E8792B;--accent-soft:#FCE6D6;--accent-ink:#8A3805;--ink:#1E1B18;--muted:#5E5852;--surface:#fff;--input:#fff;--border:#EAE5DA;--radius:16px;--shadow:0 6px 18px rgba(70,55,40,.08);--bg:#FBFAF6">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $pageTitle ?? $name }}</title>
<meta name="description" content="{{ $P('platform_landing_text') ?: __('CRM, website and marketing for property brokers: leads, follow-ups, inventory, WhatsApp, Meta ads, Hindi and English.') }}">
<link rel="icon" href="{{ $logo ? asset('storage/'.$logo) : asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
</head>
<body class="site">
<header class="site-head">
    <a href="{{ url('/') }}" class="brand" style="padding:0;color:inherit"><span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($name, 0, 1) }}@endif</span><div><b class="serif" style="font-size:1.25rem;letter-spacing:0">{{ $name }}</b></div></a>
    <nav aria-label="{{ __('Site menu') }}">
        <a href="{{ route('pricing') }}">{{ __('Pricing') }}</a>
        <span class="seg"><a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'hi' ? '' : 'on' }}">EN</a><a href="{{ route('locale', 'hi') }}" class="{{ app()->getLocale() === 'hi' ? 'on' : '' }}">हिन्दी</a></span>
        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        @if($P('platform_signup', true))<a href="{{ route('signup') }}" class="btn primary">{{ __('Start free trial') }}</a>@endif
    </nav>
</header>
@if($errors->any())<div class="alert bad" style="margin:12px auto;max-width:1100px">{{ $errors->first() }}</div>@endif
<main style="max-width:1100px;margin:0 auto;padding:clamp(14px,4vw,32px)" class="stack">@yield('content')</main>
<footer class="site-foot"><div style="max-width:1100px;margin:0 auto;display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between">
    <div><b class="serif">{{ $name }}</b><div>{{ $P('platform_support_phone') }} @if($P('platform_support_email'))· {{ $P('platform_support_email') }}@endif</div></div>
    <div class="row">@if($P('platform_terms_url'))<a href="{{ $P('platform_terms_url') }}">{{ __('Terms') }}</a>@endif<a href="{{ route('login') }}">{{ __('Log in') }}</a></div></div>
    <div style="max-width:1100px;margin:14px auto 0;font-size:0.8rem;opacity:.75">© {{ date('Y') }} {{ $name }} · {{ $P('platform_credit_text', 'Designed & Developed By Er. Ankit Sehgal') }}</div>
</footer>
</body></html>
