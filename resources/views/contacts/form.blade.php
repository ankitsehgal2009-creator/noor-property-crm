@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $contact->exists ? route('contacts.update', $contact) : route('contacts.store') }}" class="card stack" style="max-width:820px">
    @csrf @if($contact->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="type" :label="__('Type')" :value="$contact->type" :options="['owner' => __('Owner'), 'broker' => __('Broker'), 'developer' => __('Developer')]"/>
        <x-field name="name" :label="__('Name')" :value="$contact->name" required/>
        <x-field name="firm" :label="__('Firm / company')" :value="$contact->firm"/>
        <x-field name="phone" type="tel" :label="__('Phone')" :value="$contact->phone"/>
        <x-field name="alt_phone" type="tel" :label="__('Other phone')" :value="$contact->alt_phone"/>
        <x-field name="email" type="email" :label="__('Email')" :value="$contact->email"/>
        <x-field name="commission_pct" type="number" step="any" :label="__('Commission split %')" :value="$contact->commission_pct"/>
        <x-field name="notes" type="textarea" :label="__('Notes')" :value="$contact->notes" class="wide"/>
    </div>
    <div class="form-actions">
        @if($contact->exists && auth()->user()->isOwner())<button form="del" class="btn ghost" data-confirm="{{ __('Delete this contact?') }}">{{ __('Delete') }}</button>@endif
        <a href="{{ route('contacts.index') }}" class="btn">{{ __('Cancel') }}</a><button class="btn primary">{{ __('Save') }}</button>
    </div>
</form>
@if($contact->exists)<form id="del" method="POST" action="{{ route('contacts.destroy', $contact) }}">@csrf @method('DELETE')</form>@endif
@endsection
