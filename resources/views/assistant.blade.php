@extends('layouts.app')
@section('content')
@unless($enabled)<div class="alert info">{{ __('AI is not set up. The admin can add a Claude, ChatGPT or Gemini key in Admin → Integrations.') }}</div>@endunless
<div class="card flush">
    <div class="chat" style="min-height:300px">
        @if(empty($history))
            <div class="bubble in">{{ __('Namaste! Ask me things like:') }}<br>• {{ __('Aaj kitne hot leads hain?') }}<br>• {{ __('Which follow-ups are overdue?') }}<br>• {{ __('How many plots are available?') }}</div>
        @endif
        @foreach($history as $h)
            <div class="bubble out">{{ $h['q'] }}</div>
            <div class="bubble in" style="{{ $h['ok'] ? '' : 'color:#B42318' }}">{{ $h['a'] }}</div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('assistant.ask') }}" class="row" style="border-top:1px solid var(--border);padding:12px;flex-wrap:nowrap">@csrf
        <input class="input" name="q" required placeholder="{{ __('Koi bhi sawaal poochho… / Ask anything…') }}" aria-label="{{ __('Question') }}" autofocus>
        <button class="btn primary" @disabled(! $enabled)>{{ __('Ask') }}</button>
    </form>
</div>
<p class="xs muted">{{ __('Answers use your live CRM data. Each question uses AI tokens, which the admin can see.') }}</p>
@endsection
