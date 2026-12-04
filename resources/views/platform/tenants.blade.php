@extends('layouts.app')
@section('actions')<a href="{{ route('platform.tenants.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add broker') }}</a>@endsection
@section('content')
<form class="row" method="GET">
    <div class="tabs">@foreach(['' => __('All'), 'active' => __('Active'), 'trial' => __('Trial'), 'grace' => __('Grace period'), 'expired' => __('Expired'), 'suspended' => __('Paused')] as $k => $v)<a href="{{ request()->fullUrlWithQuery(['state' => $k ?: null]) }}" class="{{ (string) $state === (string) $k ? 'on' : '' }}">{{ $v }}</a>@endforeach</div>
    <input class="input" style="max-width:240px" name="q" value="{{ request('q') }}" placeholder="{{ __('Name, email, phone, city') }}" aria-label="{{ __('Search') }}">
    <select class="input" style="max-width:160px" name="plan" data-autosubmit aria-label="{{ __('Plan') }}"><option value="">{{ __('All plans') }}</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected(request('plan') == $p->id)>{{ $p->name }}</option>@endforeach</select>
    @if($state)<input type="hidden" name="state" value="{{ $state }}">@endif
    <button class="btn sm">{{ __('Filter') }}</button>
</form>
<div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Broker') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Runs till') }}</th><th>{{ __('Logins') }}</th><th>{{ __('Price') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($tenants as $t)
        <tr>
            <td><a href="{{ route('platform.tenants.show', $t) }}"><b>{{ $t->name }}</b></a><div class="xs muted">{{ $t->owner_name }} · {{ $t->phone }} · {{ $t->city }}</div></td>
            <td>{{ $t->plan?->name ?? '—' }}<div class="xs muted">{{ __(ucfirst($t->billing_cycle)) }}</div></td>
            <td>@include('platform._state')</td>
            <td>{{ $t->accessEndsAt()?->format('d M Y') ?? __('No end') }}@if(($d = $t->daysLeft()) !== null)<div class="xs muted">{{ $d >= 0 ? __(':n days left', ['n' => $d]) : __('ended :n days ago', ['n' => abs($d)]) }}</div>@endif</td>
            <td>{{ $t->users_count }}@if($t->plan?->max_users) / {{ $t->plan->max_users }}@endif</td>
            <td>{{ \App\Support\Money::inr($t->price()) }}@if($t->custom_price !== null)<div class="xs muted">{{ __('special price') }}</div>@endif</td>
            <td class="nowrap"><form method="POST" action="{{ route('platform.tenants.open', $t) }}">@csrf<button class="btn sm">{{ __('Open CRM') }}</button></form></td>
        </tr>
    @empty<tr><td colspan="7" class="empty">{{ __('No brokers yet.') }} <a href="{{ route('platform.tenants.create') }}">{{ __('Add the first one') }}</a></td></tr>@endforelse
    </tbody></table></div></div>
@endsection
