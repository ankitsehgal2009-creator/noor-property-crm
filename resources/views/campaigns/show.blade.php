@extends('layouts.app')
@section('actions')
    @php $owner = auth()->user()->isOwner(); @endphp
    @if($c->channel === 'meta_ads')
        @if($owner && in_array($c->status, ['draft', 'failed', 'pending_approval']))<form method="POST" action="{{ route('campaigns.action', $c) }}">@csrf<input type="hidden" name="action" value="launch"><button class="btn primary" data-confirm="{{ __('Launch this ad? Meta will start charging your ad account.') }}">{{ __('Launch ad') }}</button></form>@endif
        @if($c->status === 'running')<form method="POST" action="{{ route('campaigns.action', $c) }}">@csrf<input type="hidden" name="action" value="pause"><button class="btn">{{ __('Pause') }}</button></form>@endif
        @if($owner && $c->status === 'paused')<form method="POST" action="{{ route('campaigns.action', $c) }}">@csrf<input type="hidden" name="action" value="resume"><button class="btn primary">{{ __('Resume') }}</button></form>@endif
    @else
        @if($owner && $c->status !== 'completed')<form method="POST" action="{{ route('campaigns.action', $c) }}">@csrf<input type="hidden" name="action" value="send"><button class="btn primary" data-confirm="{{ __('Send to :n people now?', ['n' => $audienceCount]) }}">{{ __('Send to :n people', ['n' => $audienceCount]) }}</button></form>@endif
    @endif
    @if($owner)<form method="POST" action="{{ route('campaigns.action', $c) }}">@csrf<input type="hidden" name="action" value="delete"><button class="btn ghost" data-confirm="{{ __('Delete this campaign?') }}">{{ __('Delete') }}</button></form>@endif
@endsection
@section('content')
@if($c->error)<div class="alert bad">{{ $c->error }}</div>@endif
<section class="grid g4">
    <x-kpi :label="__('Status')" :value="__(str_replace('_', ' ', $c->status))"/>
    @if($c->channel === 'meta_ads')
        <x-kpi :label="__('Spend')" :value="\App\Support\Money::inr($c->spend)" :note="__('Daily budget :b', ['b' => \App\Support\Money::inr($c->daily_budget)])"/>
        <x-kpi :label="__('Leads')" :value="$c->leads_count" :note="$c->costPerLead() ? __('Cost per lead :c', ['c' => \App\Support\Money::inr($c->costPerLead())]) : null"/>
        <x-kpi :label="__('Visits / bookings')" :value="$visits.' / '.$won" :note="__('Reach :r · clicks :c', ['r' => $c->reach, 'c' => $c->clicks])"/>
    @else
        <x-kpi :label="__('Audience')" :value="$audienceCount" :note="__('opted-in leads')"/>
        <x-kpi :label="__('Sent')" :value="$c->sent"/>
        <x-kpi :label="__('Template')" :value="\Illuminate\Support\Str::headline($c->template?->name ?? '—')"/>
    @endif
</section>
<div class="cols">
    <div class="col-main">
        <section class="card">
            <h2 style="margin-bottom:8px">{{ __('Creative') }}</h2>
            @if($c->channel === 'meta_ads')
                <b>{{ $c->creative['headline'] ?? '' }}</b><p style="white-space:pre-line;margin:6px 0 0">{{ $c->creative['text'] ?? '' }}</p>
                <p class="xs muted">{{ __('Type') }}: {{ __($c->objective) }} · {{ __('Radius') }}: {{ $c->audience['radius_km'] ?? 25 }} km</p>
            @else
                <p style="white-space:pre-line;margin:0">{{ $c->template?->body }}</p>
            @endif
        </section>
        <section class="card flush"><div class="card-head"><h2>{{ __('Leads from this campaign') }}</h2></div>
            @forelse($leads as $l)<a class="list-row" href="{{ route('leads.show', $l) }}" style="text-decoration:none"><div class="grow"><div class="title">{{ $l->name }}</div><div class="small muted">{{ $l->phone }} · {{ __($l->stage) }}</div></div><span class="xs muted">{{ $l->created_at->diffForHumans() }}</span></a>@empty<div class="empty">{{ __('No leads yet.') }}</div>@endforelse
        </section>
    </div>
    <div class="col-side">
        <section class="card small stack">
            <div><span class="muted">{{ __('Property') }}:</span> {{ $c->property?->title ?? '—' }}</div>
            <div><span class="muted">{{ __('Created') }}:</span> {{ $c->created_at->format('d M Y') }}</div>
            @if($c->meta_campaign_id)<div><span class="muted">Meta ID:</span> {{ $c->meta_campaign_id }}</div>@endif
        </section>
    </div>
</div>
@endsection
