@extends('layouts.app')
@section('content')
<div class="plan-cards">
@foreach($plans->push(new \App\Models\Plan(['active' => true, 'is_public' => true, 'trial_days' => 14, 'features' => array_keys($features)])) as $p)
    <form method="POST" action="{{ $p->exists ? route('platform.plans.update', $p) : route('platform.plans.store') }}" class="card stack plan-card">@csrf @if($p->exists) @method('PUT') @endif
        <div class="row between"><h2>{{ $p->exists ? $p->name : __('New plan') }}</h2>@if($p->exists)<span class="chip">{{ trans_choice(':n broker|:n brokers', $p->tenants_count, ['n' => $p->tenants_count]) }}</span>@endif</div>
        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <x-field name="name" :label="__('Name')" :value="$p->name" required/>
            <x-field name="slug" :label="__('Code')" :value="$p->slug" required/>
            <x-field name="tagline" :label="__('One line')" :value="$p->tagline" class="span2"/>
            <x-field name="price_monthly" type="number" step="1" :label="__('₹ / month')" :value="$p->price_monthly ?? 0" required/>
            <x-field name="price_yearly" type="number" step="1" :label="__('₹ / year')" :value="$p->price_yearly ?? 0" required/>
            <x-field name="trial_days" type="number" :label="__('Trial days')" :value="$p->trial_days" required/>
            <x-field name="sort" type="number" :label="__('Order')" :value="$p->sort ?? 0"/>
            @foreach(\App\Models\Plan::LIMITS as $k => $label)<x-field :name="$k" type="number" :label="__($label)" :value="$p->{$k}" :placeholder="__('No limit')"/>@endforeach
        </div>
        <details><summary class="small"><b>{{ __('Modules included') }}</b> ({{ count($p->features ?? []) }}/{{ count($features) }})</summary>
            <div class="feature-grid" style="margin-top:8px">@foreach($features as $k => $label)<label class="small"><input type="checkbox" name="features[]" value="{{ $k }}" @checked(in_array($k, $p->features ?? [], true))> {{ __($label) }}</label>@endforeach</div>
        </details>
        <div class="feature-grid">
            <x-check name="white_label" :label="__('White label (own brand everywhere)')" :checked="$p->white_label"/>
            <x-check name="custom_domain" :label="__('Custom domain')" :checked="$p->custom_domain"/>
            <x-check name="is_public" :label="__('Show on pricing page')" :checked="$p->is_public"/>
            <x-check name="active" :label="__('Can be bought')" :checked="$p->active"/>
        </div>
        <button class="btn {{ $p->exists ? '' : 'primary' }}">{{ $p->exists ? __('Save plan') : __('Add plan') }}</button>
    </form>
@endforeach
</div>
@endsection
