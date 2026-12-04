@extends('platform-site.layout', ['pageTitle' => __('Pricing')])
@section('content')
<h1>{{ __('Simple pricing') }}</h1>
<p class="muted" style="margin:0">{{ __('Every plan starts with a free trial. No card needed. Prices exclude GST.') }}</p>
@include('platform-site._plans')
@endsection
