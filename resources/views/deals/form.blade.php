@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $deal->exists ? route('deals.update', $deal) : route('deals.store') }}" class="card stack" style="max-width:980px">
    @csrf @if($deal->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="client_name" :label="__('Client name')" :value="$deal->client_name" required/>
        <x-field name="client_phone" type="tel" :label="__('Client phone')" :value="$deal->client_phone"/>
        <x-field name="lead_id" :label="__('Lead')" :value="$deal->lead_id" :options="$leads->mapWithKeys(fn($l) => [$l->id => $l->name.' · '.$l->phone])" :empty="__('None')"/>
        <x-field name="property_id" :label="__('Property')" :value="$deal->property_id" :options="$properties->mapWithKeys(fn($p) => [$p->id => $p->code.' · '.$p->title])" :empty="__('None')"/>
        <x-field name="deal_value" type="number" step="any" :label="__('Deal value (₹)')" :value="$deal->deal_value" required/>
        <x-field name="stage" :label="__('Stage')" :value="$deal->stage" :options="collect(\App\Models\Deal::STAGES)->mapWithKeys(fn($s) => [$s => __($s)])"/>
        <x-field name="commission_pct" type="number" step="any" :label="__('Our commission %')" :value="$deal->commission_pct"/>
        <x-field name="commission_received" type="number" step="any" :label="__('Commission received (₹)')" :value="$deal->commission_received"/>
        <x-field name="staff_id" :label="__('Staff who closed it')" :value="$deal->staff_id" :options="$staff->pluck('name', 'id')" :empty="__('None')"/>
        <x-field name="staff_share_pct" type="number" step="any" :label="__('Staff share %')" :value="$deal->staff_share_pct"/>
        <x-field name="partner_id" :label="__('Channel partner')" :value="$deal->partner_id" :options="$partners->mapWithKeys(fn($p) => [$p->id => $p->company ?: $p->name])" :empty="__('None')"/>
        <x-field name="partner_share_pct" type="number" step="any" :label="__('Partner share % of deal value')" :value="$deal->partner_share_pct"/>
        <x-field name="token_date" type="date" :label="__('Token date')" :value="$deal->token_date?->toDateString()"/>
        <x-field name="registry_date" type="date" :label="__('Registry date')" :value="$deal->registry_date?->toDateString()"/>
        <x-field name="notes" type="textarea" :label="__('Notes')" :value="$deal->notes" class="wide"/>
    </div>
    <div class="form-actions"><a href="{{ $deal->exists ? route('deals.show', $deal) : route('deals.index') }}" class="btn">{{ __('Cancel') }}</a><button class="btn primary">{{ __('Save deal') }}</button></div>
</form>
@endsection
