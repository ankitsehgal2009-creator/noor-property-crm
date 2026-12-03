@extends('layouts.app')
@section('actions')<a href="{{ route('deals.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('New deal') }}</a>@endsection
@section('content')
@if($stats)
<section class="grid g4">
    <x-kpi :label="__('Deal value this year')" :value="\App\Support\Money::short($stats['value'])"/>
    <x-kpi :label="__('Commission earned')" :value="\App\Support\Money::short($stats['commission'])"/>
    <x-kpi :label="__('Commission received')" :value="\App\Support\Money::short($stats['received'])"/>
    <x-kpi :label="__('Client payments due')" :value="\App\Support\Money::short($stats['due'])"/>
</section>
@endif
<form class="row" method="GET">
    <input class="input" style="max-width:240px" name="q" value="{{ request('q') }}" placeholder="{{ __('Client name or phone') }}" aria-label="{{ __('Search') }}">
    <select class="input" style="max-width:170px" name="stage" data-autosubmit aria-label="{{ __('Stage') }}"><option value="">{{ __('All stages') }}</option>@foreach(\App\Models\Deal::STAGES as $s)<option value="{{ $s }}" @selected(request('stage') === $s)>{{ __($s) }}</option>@endforeach</select>
</form>
<div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Property') }}</th><th class="num">{{ __('Deal value') }}</th><th class="num">{{ __('Commission') }}</th><th class="num">{{ __('Paid') }}</th><th class="num">{{ __('Due') }}</th><th>{{ __('Stage') }}</th></tr></thead>
    <tbody>
    @forelse($deals as $d)
        <tr><td><a href="{{ route('deals.show', $d) }}" style="font-weight:700">{{ $d->client_name }}</a><div class="xs muted">{{ $d->client_phone }}</div></td>
            <td>{{ $d->property?->title ?? '—' }}</td><td class="num">{{ \App\Support\Money::short($d->deal_value) }}</td><td class="num">{{ \App\Support\Money::short($d->commission_amount) }}</td>
            <td class="num">{{ \App\Support\Money::short($d->paidTotal()) }}</td><td class="num">{{ \App\Support\Money::short($d->dueTotal()) }}</td><td><span class="chip grey">{{ __($d->stage) }}</span></td></tr>
    @empty
        <tr><td colspan="7" class="empty">{{ __('No deals yet. Open a lead and choose "Mark as booked".') }}</td></tr>
    @endforelse
    </tbody></table></div></div>
{{ $deals->links('partials.pagination') }}
@endsection
