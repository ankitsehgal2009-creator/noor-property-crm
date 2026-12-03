@extends('site.layout', ['seoTitle' => __('Properties selected for :name', ['name' => $link->client_name]), 'noindex' => true])
@section('content')
<div style="background:#2E2823;color:#F2E9DF;padding:12px clamp(14px,4vw,40px)">{{ __('Selected for :name by your property advisor', ['name' => $link->client_name]) }} · {{ trans_choice(':n property|:n properties', $props->count(), ['n' => $props->count()]) }}</div>
<main class="site-wrap stack" style="gap:20px">
    <h1 class="serif" style="font-size:clamp(26px,4vw,38px)">{{ __('Hello :name, here are your picks', ['name' => explode(' ', $link->client_name)[0]]) }}</h1>
    <div class="prop-grid">@foreach($props as $p)@include('site.card')@endforeach</div>
    <section class="card"><h2 style="margin-bottom:8px">{{ __('Want to see any of these?') }}</h2>@include('site.enquiry', ['property' => null])</section>
</main>
@endsection
