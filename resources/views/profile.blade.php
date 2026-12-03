@extends('layouts.app')
@section('content')
@php $u = auth()->user(); $canTheme = \App\Models\Setting::get('theme_user_choice', true) && (! $u->isStaff() || \App\Models\Setting::get('theme_staff_choice', false)); @endphp
<form method="POST" action="{{ route('profile.update') }}" class="card stack" style="max-width:860px">@csrf
    <h2>{{ __('My details') }}</h2>
    <div class="form-grid">
        <x-field name="name" :label="__('Name')" :value="$u->name" required/>
        <x-field name="phone" type="tel" :label="__('Phone')" :value="$u->phone"/>
        <x-field name="locale" :label="__('Language')" :value="$u->locale" :options="['en' => 'English', 'hi' => 'हिन्दी']"/>
        <div class="field"><span>{{ __('Email') }}</span><input value="{{ $u->email }}" disabled></div>
    </div>
    @if($canTheme)
        <h2>{{ __('Appearance') }}</h2>
        <div class="form-grid">
            <x-field name="theme" :label="__('Theme')" :value="$u->theme" :options="collect(\App\Support\Theme::enabledThemes())->map(fn($t) => __($t['name']))" :empty="__('Use the default')"/>
            @if(\App\Models\Setting::get('accent_user_choice', true))<x-field name="accent" :label="__('Accent colour')" :value="$u->accent" :options="collect(\App\Support\Theme::ACCENTS)->map(fn($a) => __($a['name']))" :empty="__('Use the default')"/>@endif
            <x-field name="nav_style" :label="__('Phone menu style')" :value="$u->nav_style" :options="collect(\App\Support\Theme::NAV_STYLES)->map(fn($n) => __($n))" :empty="__('Use the default')"/>
        </div>
    @endif
    <h2>{{ __('Change password') }}</h2>
    <div class="form-grid">
        <x-field name="password" type="password" :label="__('New password')" autocomplete="new-password" :hint="__('At least 8 characters. Leave empty to keep the current one.')"/>
        <x-field name="password_confirmation" type="password" :label="__('Repeat new password')" autocomplete="new-password"/>
    </div>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@endsection
