@extends('layouts.app')
@section('actions')<a href="{{ route('contacts.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add') }}</a>@endsection
@section('content')
<form class="row" method="GET">
    <div class="tabs">@foreach(['' => __('All'), 'owner' => __('Owners'), 'broker' => __('Brokers'), 'developer' => __('Developers')] as $k => $v)<a href="?type={{ $k }}" class="{{ request('type', '') === $k ? 'on' : '' }}">{{ $v }}</a>@endforeach</div>
    <input class="input" style="max-width:240px" name="q" value="{{ request('q') }}" placeholder="{{ __('Search name, phone, firm') }}" aria-label="{{ __('Search') }}">
</form>
<div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Firm') }}</th><th>{{ __('Phone') }}</th><th class="num">{{ __('Properties') }}</th><th class="num">{{ __('Commission %') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($contacts as $c)
        <tr><td><b>{{ $c->name }}</b></td><td>{{ __(ucfirst($c->type)) }}</td><td>{{ $c->firm ?: '—' }}</td>
            <td>@if($showPhone)<a href="tel:{{ $c->phone }}">{{ $c->phone }}</a>@else<span class="muted">{{ __('Hidden') }}</span>@endif</td>
            <td class="num"><a href="{{ route('properties.index', ['q' => '']) }}">{{ $c->properties_count }}</a></td><td class="num">{{ $c->commission_pct ?? '—' }}</td>
            <td class="nowrap">@if($showPhone)<a href="{{ route('contacts.edit', $c) }}" class="btn sm">{{ __('Edit') }}</a>@endif</td></tr>
    @empty
        <tr><td colspan="7" class="empty">{{ __('No contacts yet. Add property owners and other brokers here.') }}</td></tr>
    @endforelse
    </tbody></table></div></div>
{{ $contacts->links('partials.pagination') }}
@endsection
