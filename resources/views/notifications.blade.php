@extends('layouts.app')
@section('actions')<form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn">{{ __('Mark all read') }}</button></form>@endsection
@section('content')
<div class="card flush">
    @forelse($items as $n)
        <a class="list-row" href="{{ $n->url ?: '#' }}" style="text-decoration:none;{{ $n->read_at ? 'opacity:.65' : '' }}">
            <span class="avatar sm" style="background:{{ $n->read_at ? 'var(--input)' : 'var(--accent-bright)' }};color:var(--ink)"><x-icon name="bell" :size="16"/></span>
            <div class="grow"><div class="title">{{ $n->title }}</div>@if($n->body)<div class="small muted">{{ $n->body }}</div>@endif</div>
            <span class="xs muted nowrap">{{ $n->created_at->diffForHumans() }}</span>
        </a>
    @empty
        <div class="empty">{{ __('No notifications.') }}</div>
    @endforelse
</div>
{{ $items->links('partials.pagination') }}
@endsection
