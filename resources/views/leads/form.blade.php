@extends('layouts.app')
@section('content')
@php $isPartner = auth()->user()->isPartner(); @endphp
<form method="POST" action="{{ $lead->exists ? route('leads.update', $lead) : route('leads.store') }}" class="card stack">
    @csrf @if($lead->exists) @method('PUT') @endif
    <h2>{{ __('Contact') }}</h2>
    <div class="form-grid">
        <x-field name="name" :label="__('Name')" :value="$prefill['name'] ?? $lead->name" required/>
        <x-field name="phone" type="tel" :label="__('Mobile number')" :value="$prefill['phone'] ?? $lead->phone" required inputmode="tel"/>
        <x-field name="alt_phone" type="tel" :label="__('Other number')" :value="$lead->alt_phone"/>
        <x-field name="email" type="email" :label="__('Email')" :value="$lead->email"/>
        @unless($isPartner)
            <x-field name="source" :label="__('Source')" :value="$lead->source" :options="collect(\App\Models\Lead::SOURCES)->mapWithKeys(fn($s) => [$s => __($s)])" required/>
        @else
            <input type="hidden" name="source" value="partner">
        @endunless
        <x-check name="whatsapp_opt_in" :label="__('Customer agreed to WhatsApp messages')" :checked="$lead->whatsapp_opt_in"/>
    </div>
    <h2>{{ __('Requirement') }}</h2>
    <div class="form-grid">
        <x-field name="purpose" :label="__('Wants to')" :value="$lead->purpose ?? 'buy'" :options="['buy' => __('Buy'), 'rent' => __('Rent'), 'sell' => __('Sell')]"/>
        <x-field name="property_type" :label="__('Property type')" :value="$lead->property_type" :options="collect(\App\Models\Property::TYPES)->mapWithKeys(fn($s) => [$s => __($s)])" :empty="__('Any')"/>
        <x-field name="preferred_sectors" :label="__('Preferred sectors / areas')" :value="$lead->preferred_sectors" :hint="__('Comma separated, e.g. Sector 3, Sector 5')"/>
        <x-field name="budget_min" type="number" :label="__('Budget from (₹)')" :value="$lead->budget_min" step="any" inputmode="numeric"/>
        <x-field name="budget_max" type="number" :label="__('Budget up to (₹)')" :value="$lead->budget_max" step="any" inputmode="numeric" :hint="__('Example: 8000000 for ₹ 80 lakh')"/>
        <x-field name="area_min" type="number" :label="__('Area from')" :value="$lead->area_min" step="any"/>
        <x-field name="area_max" type="number" :label="__('Area up to')" :value="$lead->area_max" step="any"/>
        <x-field name="area_unit" :label="__('Area unit')" :value="$lead->area_unit" :options="collect(\App\Support\Area::units())->mapWithKeys(fn($v, $k) => [$k => \App\Support\Area::label($k)])"/>
    </div>
    <h2>{{ __('Status') }}</h2>
    <div class="form-grid">
        @unless($isPartner)
            <x-field name="stage" :label="__('Stage')" :value="$lead->stage" :options="collect(\App\Models\Lead::STAGES)->mapWithKeys(fn($s) => [$s => __($s)])" required/>
        @else
            <input type="hidden" name="stage" value="{{ $lead->stage ?? 'new' }}">
        @endunless
        <x-field name="temperature" :label="__('Hot / warm / cold')" :value="$lead->temperature" :options="['hot' => __('Hot'), 'warm' => __('Warm'), 'cold' => __('Cold')]" required/>
        @if(auth()->user()->isOwner())
            <x-field name="assigned_to" :label="__('Assigned staff')" :value="$lead->assigned_to" :options="$staff->pluck('name', 'id')" :empty="__('Auto (round-robin)')"/>
            <x-field name="partner_id" :label="__('Channel partner')" :value="$lead->partner_id" :options="$partners->mapWithKeys(fn($p) => [$p->id => $p->company ?: $p->name])" :empty="__('None')"/>
        @endif
        <x-field name="next_follow_up" type="date" :label="__('Next follow-up')" :value="$lead->next_follow_up?->toDateString()"/>
        <x-field name="lost_reason" :label="__('Lost reason (if lost)')" :value="$lead->lost_reason"/>
        <input type="hidden" name="property_id" value="{{ $prefill['property_id'] ?? $lead->property_id }}">
        <x-field name="notes" type="textarea" :label="__('Notes')" :value="$lead->notes" class="wide"/>
    </div>
    <div class="form-actions">
        <a href="{{ $lead->exists ? route('leads.show', $lead) : route('leads.index') }}" class="btn">{{ __('Cancel') }}</a>
        <button class="btn primary">{{ __('Save lead') }}</button>
    </div>
</form>
@endsection
