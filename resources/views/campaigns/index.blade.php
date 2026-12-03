@extends('layouts.app')
@section('actions')
    <a href="{{ route('campaigns.create', ['channel' => 'whatsapp']) }}" class="btn">{{ __('WhatsApp campaign') }}</a>
    <a href="{{ route('campaigns.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('New ad') }}</a>
@endsection
@section('content')
<section class="grid g4">
    <x-kpi :label="__('Ad spend')" :value="\App\Support\Money::short($totals['spend'])"/>
    <x-kpi :label="__('Leads from campaigns')" :value="$totals['leads']" :note="$totals['leads'] ? __('Cost per lead :c', ['c' => \App\Support\Money::inr($totals['spend'] / max(1, $totals['leads']))]) : null"/>
    <x-kpi :label="__('WhatsApp messages sent')" :value="$totals['sent']"/>
    <x-kpi :label="__('Ad leads that booked')" :value="$totals['won']"/>
</section>
@unless($metaReady)<div class="alert info">{{ __('Meta (Instagram / Facebook) is not connected yet. You can prepare ads now; they will be saved as drafts until the Admin connects the Meta app in Admin → Integrations.') }}</div>@endunless
<div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Campaign') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Spend') }}</th><th class="num">{{ __('Leads') }}</th><th class="num">{{ __('Cost / lead') }}</th><th class="num">{{ __('Sent') }}</th></tr></thead>
    <tbody>
    @forelse($campaigns as $c)
        <tr><td><a href="{{ route('campaigns.show', $c) }}" style="font-weight:700">{{ $c->name }}</a><div class="xs muted">{{ $c->property?->title }}</div></td>
            <td>{{ $c->channel === 'whatsapp' ? 'WhatsApp' : __('Instagram / Facebook') }}</td>
            <td><span class="chip {{ $c->status === 'running' ? 'ok' : ($c->status === 'failed' ? 'bad' : 'grey') }}">{{ __(str_replace('_', ' ', $c->status)) }}</span></td>
            <td class="num">{{ $c->channel === 'meta_ads' ? \App\Support\Money::inr($c->spend) : '—' }}</td><td class="num">{{ $c->leads_count }}</td>
            <td class="num">{{ $c->costPerLead() ? \App\Support\Money::inr($c->costPerLead()) : '—' }}</td><td class="num">{{ $c->channel === 'whatsapp' ? $c->sent : '—' }}</td></tr>
    @empty
        <tr><td colspan="7" class="empty">{{ __('No campaigns yet.') }}</td></tr>
    @endforelse
    </tbody></table></div></div>
{{ $campaigns->links('partials.pagination') }}
@endsection
