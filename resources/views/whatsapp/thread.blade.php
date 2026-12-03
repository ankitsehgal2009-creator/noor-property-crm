@extends('layouts.app')
@section('actions')
    @if($lead)<a href="{{ route('leads.show', $lead) }}" class="btn">{{ __('Open lead') }}</a>@endif
    <a href="{{ \App\Services\WhatsAppService::link($phone) }}" target="_blank" rel="noopener" class="btn wa">{{ __('Open in WhatsApp') }}</a>
@endsection
@section('content')
<div class="card flush">
    <div class="chat" id="chat">
        @forelse($messages as $m)
            <div class="bubble {{ $m->direction }}">{{ $m->body }}<span class="meta">{{ $m->created_at->format('d M h:i A') }}@if($m->direction === 'out') · {{ __($m->status) }}@endif @if($m->error) · {{ $m->error }}@endif</span></div>
        @empty
            <div class="empty">{{ __('No messages yet.') }}</div>
        @endforelse
    </div>
    <div style="border-top:1px solid var(--border);padding:12px" class="stack">
        @if($windowOpen && $wa->apiReady())
            <form method="POST" action="{{ route('whatsapp.send', $phone) }}" class="row" style="flex-wrap:nowrap">@csrf
                <textarea class="input" name="body" rows="2" required placeholder="{{ __('Type a reply…') }}" aria-label="{{ __('Message') }}">{{ $draft }}</textarea>
                <button class="btn primary">{{ __('Send') }}</button>
            </form>
            @if(\App\Support\Feature::on('ai'))<a href="?draft=1" class="btn sm" style="align-self:flex-start"><x-icon name="assistant" :size="14"/>{{ __('Draft a reply with AI') }}</a>@endif
        @else
            <p class="small muted" style="margin:0">{{ $wa->apiReady() ? __('More than 24 hours since the customer last wrote, so WhatsApp only allows an approved template.') : __('Link mode: use "Open in WhatsApp" to reply from your phone.') }}</p>
        @endif
        @if($wa->apiReady() && $templates->count())
            <form method="POST" action="{{ route('whatsapp.send', $phone) }}" class="row">@csrf
                <select name="template_id" class="input" style="max-width:280px" aria-label="{{ __('Template') }}">@foreach($templates->where('meta_status', 'approved') as $t)<option value="{{ $t->id }}">{{ \Illuminate\Support\Str::headline($t->name) }} ({{ strtoupper($t->language) }})</option>@endforeach</select>
                <button class="btn">{{ __('Send template') }}</button>
            </form>
        @endif
    </div>
</div>
@push('scripts')<script>const c=document.getElementById('chat');if(c)c.scrollTop=c.scrollHeight;</script>@endpush
@endsection
