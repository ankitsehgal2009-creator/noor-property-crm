@php $cur = \App\Support\Theme::current(); $biz = \App\Models\Setting::get('business_name', 'NOOR Property'); $logo = \App\Models\Setting::get('logo'); @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="{{ \App\Support\Theme::cssVars($cur) }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ __('Log in') }} · {{ $biz }}</title>
<meta name="robots" content="noindex"><link rel="manifest" href="{{ route('pwa.manifest') }}">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Noto+Sans+Devanagari:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
</head>
<body style="display:flex;align-items:center;justify-content:center;padding:20px">
<main class="card" style="width:100%;max-width:420px;padding:28px;backdrop-filter:var(--blur);-webkit-backdrop-filter:var(--blur)">
    <div class="brand" style="padding:0 0 18px">
        <span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($biz, 0, 1) }}@endif</span>
        <div><b>{{ $biz }}</b><span>{{ __('Property CRM') }}</span></div>
    </div>
    <h1 style="margin-bottom:4px">{{ __('Log in') }}</h1>
    <p class="muted small" style="margin:0 0 18px">{{ __('Owner, staff and partner logins all start here.') }}</p>
    @if(session('bad'))<div class="alert bad" style="margin-bottom:12px">{{ session('bad') }}</div>@endif
    <form method="POST" action="{{ route('login') }}" class="stack">@csrf
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="username" autofocus/>
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="current-password"/>
        <x-check name="remember" :label="__('Keep me logged in')" :checked="true"/>
        <button class="btn primary block">{{ __('Log in') }}</button>
    </form>
    <div class="row between" style="margin-top:16px">
        <div class="seg"><a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}">EN</a><a href="{{ route('locale', 'hi') }}" class="{{ app()->getLocale() === 'hi' ? 'on' : '' }}">हिन्दी</a></div>
        <a href="{{ route('public.home') }}" class="small">{{ __('Visit website') }}</a>
    </div>
    <div class="credit" style="margin-top:18px">{{ __('Designed & Developed By') }} Er. Ankit Sehgal</div>
</main>
</body>
</html>
