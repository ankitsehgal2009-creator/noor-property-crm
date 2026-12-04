@extends('layouts.app')
@section('content')
<form method="POST" action="{{ route('platform.tenants.store') }}" class="card stack" style="max-width:860px">@csrf
    <h2>{{ __('Business') }}</h2>
    <div class="form-grid">
        <x-field name="business_name" :label="__('Business name')" required/>
        <x-field name="city" :label="__('City')" value="New Chandigarh"/>
        <x-field name="owner_name" :label="__('Owner name')" required/>
        <x-field name="phone" :label="__('Owner phone')"/>
        <x-field name="email" type="email" :label="__('Owner login email')" required/>
        <x-field name="password" type="text" :label="__('Owner password')" :hint="__('Leave empty to make one; it is shown once after saving.')" autocomplete="off"/>
    </div>
    <h2>{{ __('Plan') }}</h2>
    <div class="form-grid">
        <x-field name="plan_id" :label="__('Plan')" :options="$plans->mapWithKeys(fn($p) => [$p->id => $p->name.' · ₹'.number_format($p->price_monthly).'/'.__('month')])->all()" :value="$plans->firstWhere('slug', 'pro')?->id" required/>
        <x-field name="billing_cycle" :label="__('Billing')" :options="['monthly' => __('Monthly'), 'yearly' => __('Yearly')]" value="monthly"/>
        <x-field name="trial_days" type="number" :label="__('Free trial days')" value="14" min="0" max="365" required/>
        <x-field name="subscription_ends_at" type="date" :label="__('Paid till (if already paid)')"/>
        <x-field name="domain" :label="__('Custom domain (optional)')" placeholder="crm.brokername.in" :hint="__('Point the domain to this server, then the broker’s built-in website and CRM open there.')"/>
        <x-field name="notes" type="textarea" :label="__('Private notes')"/>
    </div>
    <div class="row"><button class="btn primary">{{ __('Create broker') }}</button><a href="{{ route('platform.tenants') }}" class="btn ghost">{{ __('Cancel') }}</a></div>
</form>
@endsection
