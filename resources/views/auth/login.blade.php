@php $cur = \App\Support\Theme::current(); $biz = \App\Support\Branding::appName(); $bg = \App\Support\Branding::loginBackground(); $logo = \App\Models\Setting::get('logo'); @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="{{ \App\Support\Theme::cssVars($cur) }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ __('Log in') }} · {{ $biz }}</title>
<meta name="robots" content="noindex"><link rel="manifest" href="{{ route('pwa.manifest') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
<link rel="icon" href="{{ \App\Support\Branding::favicon() }}">
{!! \App\Support\Branding::head() !!}
@if($bg)<style>body::before{background:url('{{ $bg }}') center/cover no-repeat}</style>@endif
</head>
<body style="display:flex;align-items:center;justify-content:center;padding:20px">
<main class="card" style="width:100%;max-width:420px;padding:28px;backdrop-filter:var(--blur);-webkit-backdrop-filter:var(--blur)">
    <div class="brand" style="padding:0 0 18px">
        <span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($biz, 0, 1) }}@endif</span>
        <div><b>{{ $biz }}</b><span>{{ \App\Models\Setting::get('brand_tagline') ?: __('Property CRM') }}</span></div>
    </div>
    <h1 style="margin-bottom:4px">{{ \App\Models\Setting::get('brand_login_title') ?: __('Log in') }}</h1>
    <p class="muted small" style="margin:0 0 18px">{{ \App\Models\Setting::get('brand_login_text') ?: __('Owner, staff and partner logins all start here.') }}</p>
    @if($errors->any())<div class="alert bad" style="margin-bottom:12px">{{ $errors->first() }}</div>@endif
    @if(session('bad'))<div class="alert bad" style="margin-bottom:12px">{{ session('bad') }}</div>@endif
    <form method="POST" action="{{ route('login') }}" class="stack">@csrf
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="username" autofocus/>
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="current-password"/>
        <x-check name="remember" :label="__('Keep me logged in')" :checked="true"/>
        <button class="btn primary block">{{ __('Log in') }}</button>
    </form>
    <div class="row between" style="margin-top:16px">
        <div class="seg"><a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}">EN</a><a href="{{ route('locale', 'hi') }}" class="{{ app()->getLocale() === 'hi' ? 'on' : '' }}">हिन्दी</a></div>
        @if(\App\Support\Tenancy::current())<a href="{{ route('public.home') }}" class="small">{{ __('Visit website') }}</a>@elseif(\App\Models\Setting::platform('platform_signup', true))<a href="{{ route('signup') }}" class="small">{{ __('New broker? Start free trial') }}</a>@endif
    </div>
    <div class="credit" style="margin-top:18px">@include('partials.credit')</div>
</main>
</body>
</html>
