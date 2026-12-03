@extends('site.layout', ['seoTitle' => __('Privacy policy')])
@section('content')
@php $biz = \App\Models\Setting::get('business_name', 'NOOR Property'); @endphp
<main class="site-wrap stack" style="max-width:860px">
    <h1 class="serif" style="font-size:34px">{{ __('Privacy policy') }}</h1>
    <div class="card stack small">
        <p>{{ __(':biz collects your name, phone number and property requirement when you fill a form, message us on WhatsApp, or respond to our ads. We use them only to help you find a property and to contact you about it.', ['biz' => $biz]) }}</p>
        <p>{{ __('We send WhatsApp messages only if you agreed. Reply STOP at any time to stop them.') }}</p>
        <p>{{ __('We do not sell your details. Our staff and partner brokers see only what they need to serve you.') }}</p>
        <p>{{ __('To see, correct or delete your details, contact us at :phone or :email.', ['phone' => \App\Models\Setting::get('business_phone'), 'email' => \App\Models\Setting::get('business_email')]) }}</p>
    </div>
</main>
@endsection
