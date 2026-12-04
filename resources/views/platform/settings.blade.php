@extends('layouts.app')
@section('content')
@php $P = fn($k, $d = null) => \App\Models\Setting::platform($k, $d); $mask = fn($k) => $P($k) ? '••••'.substr((string) $P($k), -4) : ''; @endphp
<nav class="tabs">@foreach($tabs as $k => $v)<a href="{{ route('platform.settings', $k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ __($v) }}</a>@endforeach</nav>
<form method="POST" action="{{ route('platform.settings.save', $tab) }}" enctype="multipart/form-data" class="card stack" style="max-width:900px">@csrf
@if($tab === 'general')
    <div class="form-grid">
        <x-field name="platform_name" :label="__('Platform name')" :value="$P('platform_name', 'NOOR Property CRM')" required/>
        <label class="field"><span>{{ __('Platform logo') }}</span><input type="file" name="platform_logo" accept="image/*">@if($P('platform_logo'))<img src="{{ asset('storage/'.$P('platform_logo')) }}" alt="" style="height:40px;margin-top:6px">@endif</label>
        <x-field name="platform_support_email" type="email" :label="__('Support email (shown to brokers)')" :value="$P('platform_support_email')"/>
        <x-field name="platform_support_phone" :label="__('Support phone / WhatsApp')" :value="$P('platform_support_phone')"/>
        <x-field name="platform_credit_text" :label="__('Developer credit (footer, login, prints)')" :value="$P('platform_credit_text', 'Designed & Developed By Er. Ankit Sehgal')"/>
        <x-field name="platform_default_tenant_id" :label="__('Main domain shows this broker’s website')" :options="$tenants->pluck('name', 'id')->all()" :value="$P('platform_default_tenant_id')" :empty="__('None – show the platform page (pricing & sign-up)')"/>
    </div>
    <x-check name="platform_white_label_hides_credit" :label="__('Let white-label brokers hide the developer credit')" :checked="$P('platform_white_label_hides_credit', false)"/>
@elseif($tab === 'billing')
    <p class="small muted" style="margin:0">{{ __('Brokers pay you here. Keys come from the Razorpay dashboard → Account & settings → API keys. Add a webhook to :u for the events payment.captured and order.paid.', ['u' => route('billing.webhook')]) }}</p>
    <div class="form-grid">
        <x-field name="platform_razorpay_key" :label="__('Razorpay key id')" :value="$P('platform_razorpay_key')" placeholder="rzp_live_…"/>
        <x-field name="platform_razorpay_secret" :label="__('Razorpay key secret')" :value="$mask('platform_razorpay_secret')" autocomplete="off"/>
        <x-field name="platform_razorpay_webhook_secret" :label="__('Webhook secret')" :value="$mask('platform_razorpay_webhook_secret')" autocomplete="off"/>
        <x-field name="platform_gst_pct" type="number" step="0.01" :label="__('GST %')" :value="$P('platform_gst_pct', 18)" required/>
        <x-field name="platform_grace_days" type="number" :label="__('Grace days after the end date')" :value="$P('platform_grace_days', 3)" required/>
        <x-field name="platform_invoice_prefix" :label="__('Invoice number prefix')" :value="$P('platform_invoice_prefix', 'NOOR')" required/>
        <x-field name="platform_invoice_name" :label="__('Seller name on invoices')" :value="$P('platform_invoice_name', 'AKMedTech Solutions')"/>
        <x-field name="platform_invoice_gstin" :label="__('Your GSTIN')" :value="$P('platform_invoice_gstin')"/>
        <x-field name="platform_invoice_address" type="textarea" :label="__('Address on invoices')" :value="$P('platform_invoice_address')"/>
        <x-field name="platform_upi_id" :label="__('UPI id for manual payments')" :value="$P('platform_upi_id')"/>
        <x-field name="platform_bank_details" type="textarea" :label="__('Bank details for transfers')" :value="$P('platform_bank_details')"/>
    </div>
    <span class="chip {{ $billing->razorpayReady() ? 'ok' : 'wait' }}" style="align-self:flex-start">{{ $billing->razorpayReady() ? __('Online payments ready') : __('Online payments not set up – brokers see UPI / bank details') }}</span>
@elseif($tab === 'signup')
    <x-check name="platform_signup" :label="__('Brokers can sign up themselves for a free trial')" :checked="$P('platform_signup', true)"/>
    <div class="form-grid">
        <x-field name="platform_trial_plan" :label="__('Plan for self sign-ups (during trial)')" :options="$plans->pluck('name', 'slug')->all()" :value="$P('platform_trial_plan', 'pro')"/>
        <x-field name="platform_terms_url" type="url" :label="__('Terms of service link')" :value="$P('platform_terms_url')"/>
        <x-field name="platform_landing_title" :label="__('Platform page headline')" :value="$P('platform_landing_title')" :placeholder="__('The CRM made for Indian property brokers')" class="span2"/>
        <x-field name="platform_landing_text" type="textarea" :label="__('Platform page text')" :value="$P('platform_landing_text')" class="span2"/>
        <x-field name="platform_landing_points" type="textarea" rows="6" :label="__('Feature points (one per line)')" :value="$P('platform_landing_points')" class="span2"/>
    </div>
    <p class="small" style="margin:0">{{ __('Pages:') }} <a href="{{ route('pricing') }}" target="_blank">{{ route('pricing') }}</a> · <a href="{{ route('signup') }}" target="_blank">{{ route('signup') }}</a></p>
@elseif($tab === 'email')
    <p class="small muted" style="margin:0">{{ __('Used for trial and renewal reminders and owner digests. Leave empty to use the server mail settings.') }}</p>
    <div class="form-grid">
        <x-field name="platform_mail_from_name" :label="__('From name')" :value="$P('platform_mail_from_name')"/>
        <x-field name="platform_mail_from" type="email" :label="__('From email')" :value="$P('platform_mail_from')"/>
        <x-field name="platform_smtp_host" :label="__('SMTP host')" :value="$P('platform_smtp_host')" placeholder="smtp.stackmail.com"/>
        <x-field name="platform_smtp_port" type="number" :label="__('SMTP port')" :value="$P('platform_smtp_port', 587)"/>
        <x-field name="platform_smtp_user" :label="__('SMTP user')" :value="$P('platform_smtp_user')"/>
        <x-field name="platform_smtp_password" :label="__('SMTP password')" :value="$mask('platform_smtp_password')" autocomplete="off"/>
        <x-field name="platform_smtp_encryption" :label="__('Encryption')" :options="['tls' => 'TLS', 'ssl' => 'SSL', 'none' => __('None')]" :value="$P('platform_smtp_encryption', 'tls')"/>
    </div>
@endif
    <button class="btn primary" style="align-self:flex-start">{{ __('Save') }}</button>
</form>
@endsection
