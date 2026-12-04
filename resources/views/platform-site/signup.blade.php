@extends('platform-site.layout', ['pageTitle' => __('Start free trial')])
@section('content')
<form method="POST" action="{{ route('signup') }}" class="card stack" style="max-width:640px;width:100%;margin:0 auto">@csrf
    <h1>{{ __('Start your free trial') }}</h1>
    <p class="muted small" style="margin:0">{{ __('Your CRM is ready in a minute. Add your staff, properties and leads after you log in.') }}</p>
    <div class="form-grid">
        <x-field name="business_name" :label="__('Business name')" required/>
        <x-field name="city" :label="__('City')"/>
        <x-field name="owner_name" :label="__('Your name')" required/>
        <x-field name="phone" type="tel" :label="__('Mobile number')" required/>
        <x-field name="email" type="email" :label="__('Email (your login)')" required autocomplete="username"/>
        <x-field name="plan" :label="__('Plan')" :options="$plans->pluck('name', 'slug')->all()" :value="$chosen ?: \App\Models\Setting::platform('platform_trial_plan', 'pro')"/>
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password"/>
        <x-field name="password_confirmation" type="password" :label="__('Password again')" required autocomplete="new-password"/>
    </div>
    <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <x-check name="agree" :label="__('I agree to the terms of service')"/>
    <button class="btn primary">{{ __('Create my CRM') }}</button>
    <p class="small muted" style="margin:0">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</form>
@endsection
