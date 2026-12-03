@extends('layouts.app')
@section('content')
@if(! $wa->apiReady())
    <div class="alert info">{{ __('WhatsApp is in link mode: buttons open WhatsApp on your phone with the message ready. To receive and send messages here, connect the WhatsApp Business API in Admin → Integrations.') }}</div>
@endif
<div class="card flush">
    <div class="card-head"><h2>{{ __('Conversations') }}</h2><span class="xs muted">{{ __('Customers who message you appear here automatically, and become leads.') }}</span></div>
    @forelse($threads as $t)
        @php $m = $last[$t->last_id] ?? null; @endphp
        <a class="list-row" href="{{ route('whatsapp.thread', $t->phone) }}" style="text-decoration:none">
            <span class="avatar sm">{{ mb_substr($m?->lead?->name ?? '#', 0, 1) }}</span>
            <div class="grow"><div class="title">{{ $m?->lead?->name ?? '+'.$t->phone }} @if($t->unread)<span class="badge">{{ $t->unread }}</span>@endif</div><div class="small muted">{{ $m && $m->direction === 'out' ? __('You').': ' : '' }}{{ \Illuminate\Support\Str::limit($m?->body, 80) }}</div></div>
            <div style="text-align:right"><div class="xs muted">{{ $m?->created_at?->diffForHumans() }}</div>@if($m?->lead?->assignee)<div class="xs">{{ $m->lead->assignee->name }}</div>@endif</div>
        </a>
    @empty
        <div class="empty">{{ __('No conversations yet.') }}</div>
    @endforelse
</div>
@endsection
