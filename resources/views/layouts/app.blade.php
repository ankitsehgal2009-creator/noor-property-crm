@php
    $cur = \App\Support\Theme::current();
    $menu = \App\Support\Menu::items(auth()->user());
    $groups = ['work' => __('Workspace'), 'grow' => __('Grow'), 'tools' => __('Tools'), 'platform' => __('Platform')];
    $active = $active ?? '';
    $unread = \App\Models\InboxNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
    $logo = \App\Models\Setting::get('logo');
    $biz = \App\Support\Branding::appName();
    $tagline = \App\Models\Setting::get('brand_tagline') ?: __('Property CRM');
    $viewing = auth()->user()->isSuperAdmin() ? \App\Support\Tenancy::current() : null;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="{{ \App\Support\Theme::cssVars($cur) }}" data-theme="{{ $cur['key'] }}" data-mode="{{ $cur['theme']['mode'] }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="{{ $cur['accent']['c'] }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="robots" content="noindex">
<title>{{ $title ?? __('Dashboard') }} · {{ $biz }}</title>
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<link rel="icon" href="{{ \App\Support\Branding::favicon() }}">
<link rel="apple-touch-icon" href="{{ $logo ? asset('storage/'.$logo) : asset('icon-192.png') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
{!! \App\Support\Branding::head() !!}
@stack('head')
</head>
<body>
<a href="#main" class="sr-only">{{ __('Skip to content') }}</a>

<header class="mobile-top">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($biz, 0, 1) }}@endif</span>
        <div><b>{{ $biz }}</b></div>
    </a>
    <div class="row" style="gap:8px">
        <a class="icon-btn" href="{{ route('locale', app()->getLocale() === 'hi' ? 'en' : 'hi') }}" aria-label="{{ __('Change language') }}"><b style="font-size:13px">{{ app()->getLocale() === 'hi' ? 'EN' : 'हिं' }}</b></a>
        <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="{{ __('Notifications') }}"><x-icon name="bell"/>@if($unread)<span class="dot"></span>@endif</a>
    </div>
</header>

<div class="shell">
    <nav class="rail" aria-label="{{ __('Main menu') }}">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else{{ mb_substr($biz, 0, 1) }}@endif</span>
            <div><b>{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::limit($biz, 16, '')) }}</b><span>{{ $tagline }}</span></div>
        </a>
        @foreach($groups as $g => $label)
            @php $items = array_filter($menu, fn($i) => $i['group'] === $g); @endphp
            @if($items)
                <div class="rail-group">{{ $label }}</div>
                @foreach($items as $i)
                    <a href="{{ route($i['route']) }}" class="nav {{ $active === $i['key'] ? 'on' : '' }}" title="{{ __($i['label']) }}" @if($active === $i['key']) aria-current="page" @endif>
                        <x-icon :name="$i['icon']"/><span>{{ __($i['label']) }}</span>
                        @if($i['key'] === 'tasks' && ($n = \App\Models\Task::pending()->visibleTo(auth()->user())->where('due_at', '<=', now()->endOfDay())->count()))<span class="badge">{{ $n }}</span>@endif
                    </a>
                @endforeach
            @endif
        @endforeach
        <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">@csrf
            <button class="nav" style="all:unset;display:flex;align-items:center;gap:12px;min-height:42px;padding:8px 10px;cursor:pointer;border-radius:12px;font-size:14px" title="{{ __('Log out') }}"><x-icon name="logout"/><span>{{ __('Log out') }}</span></button>
        </form>
        <div class="rail-foot">@include('partials.credit') · v{{ \App\Support\Version::current() }}</div>
    </nav>

    <main class="main" id="main">
        <div class="topbar">
            <div class="page-title">
                <h1>{{ $title ?? '' }}</h1>
                @isset($subtitle)<p>{{ $subtitle }}</p>@endisset
            </div>
            <div class="actions">
                @yield('actions')
                <form action="{{ route('search') }}" class="search desk-only" role="search">
                    <x-icon name="search" :size="16"/>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search leads, phone, property') }}" aria-label="{{ __('Search') }}">
                </form>
                <div class="seg desk-only" role="group" aria-label="{{ __('Language') }}">
                    <a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}">EN</a>
                    <a href="{{ route('locale', 'hi') }}" class="{{ app()->getLocale() === 'hi' ? 'on' : '' }}" lang="hi">हिन्दी</a>
                </div>
                <a class="icon-btn desk-only" href="{{ route('notifications.index') }}" aria-label="{{ __('Notifications') }}"><x-icon name="bell"/>@if($unread)<span class="dot"></span>@endif</a>
                <a href="{{ route('profile') }}" class="avatar desk-only" title="{{ auth()->user()->name }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</a>
            </div>
        </div>

        @if($viewing)<div class="alert viewing" role="status"><span>{{ __('You are inside :b’s CRM as the platform admin.', ['b' => $viewing->name]) }} <span class="chip">{{ __(ucfirst($viewing->state())) }}</span></span>
            <span class="row" style="gap:6px"><a class="btn sm" href="{{ route('platform.tenants.show', $viewing) }}">{{ __('Broker details') }}</a><form method="POST" action="{{ route('platform.leave') }}">@csrf<button class="btn sm primary">{{ __('Back to platform') }}</button></form></span></div>@endif
        @php $tn = auth()->user()->isSuperAdmin() ? null : \App\Support\Tenancy::current(); $left = $tn?->daysLeft(); @endphp
        @if($tn && $left !== null && $left <= 7 && auth()->user()->isOwner() && ! request()->routeIs('billing.*'))<div class="alert {{ $left < 0 ? 'bad' : 'wait' }}" role="status">{{ $left < 0 ? __('Your plan has ended. Renew to avoid the CRM locking.') : ($tn->onTrial() ? __('Your free trial ends in :n days.', ['n' => max(0, $left)]) : __('Your plan ends in :n days.', ['n' => max(0, $left)])) }} <a href="{{ route('billing.index') }}"><b>{{ __('Renew now') }}</b></a></div>@endif
        @if(session('ok'))<div class="alert ok" role="status">{{ session('ok') }}</div>@endif
        @if(session('bad'))<div class="alert bad" role="alert">{{ session('bad') }}</div>@endif
        @if($errors->any())<div class="alert bad" role="alert">{{ $errors->first() }}</div>@endif

        @yield('content')

        <div class="credit">@include('partials.credit')</div>
    </main>
</div>

@include('partials.bottom-nav', ['cur' => $cur, 'active' => $active, 'menu' => $menu])

<script src="{{ asset('js/app.js') }}?v={{ \App\Support\Version::current() }}" defer></script>
@stack('scripts')
</body>
</html>
