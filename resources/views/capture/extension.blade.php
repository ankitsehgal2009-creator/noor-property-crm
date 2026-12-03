@extends('layouts.app')
@section('actions')<a href="{{ route('capture.index') }}" class="btn">{{ __('Captured properties') }}</a>@endsection
@section('content')
@if($newKey)
<div class="card" style="border-color:var(--accent)">
    <div class="card-head"><b>{{ __('Your new connection key') }}</b><span class="chip">{{ __('shown once') }}</span></div>
    <div class="row"><input class="input" style="font-family:monospace;flex:1" value="{{ $newKey }}" readonly id="newKey" aria-label="{{ __('Connection key') }}"><button type="button" class="btn sm" data-copy="{{ $newKey }}" data-copied="{{ __('Copied') }}">{{ __('Copy') }}</button></div>
    <p class="small muted">{{ __('Paste it in the extension under “Use a key”. Anyone with this key can save listings to your CRM, so keep it private.') }}</p>
</div>
@endif
<section class="grid g2">
    <div class="card">
        <div class="card-head"><b>{{ __('1. Install NOOR Property Capture') }}</b><span class="chip">v{{ $version }}</span></div>
        <ol class="small" style="padding-left:18px;margin:0 0 14px;line-height:1.7">
            <li>{{ __('Download the zip and unzip it into a folder you will keep.') }}</li>
            <li>{!! __('In Chrome open :url and switch on Developer mode (top right).', ['url' => '<code>chrome://extensions</code>']) !!}</li>
            <li>{{ __('Click “Load unpacked” and choose the noor-property-capture folder.') }}</li>
            <li>{{ __('Pin the extension, click it and sign in with your CRM email and password.') }}</li>
        </ol>
        <a href="{{ route('capture.download') }}" class="btn primary"><x-icon name="download" :size="18"/>{{ __('Download extension') }}</a>
        <p class="xs muted" style="margin-top:10px">{{ __('This download already knows your CRM address (:host), so there is nothing to set up.', ['host' => request()->getHost()]) }}</p>
    </div>
    <div class="card">
        <div class="card-head"><b>{{ __('2. Capture listings') }}</b></div>
        <ul class="small" style="padding-left:18px;margin:0;line-height:1.7">
            <li>{{ __('Open a search results page on 99acres, MagicBricks, Housing.com, NoBroker, Square Yards, OLX and others.') }}</li>
            <li>{{ __('Click the extension and press “Capture this page”. Choose more pages to follow the portal’s “Next” link, with a pause between pages.') }}</li>
            <li>{{ __('Listings land in Captured properties. Seeing a listing again updates it and records price drops.') }}</li>
            <li>{{ __('Add good ones to inventory as drafts, save the dealer as a contact, or track the rate against competitors.') }}</li>
        </ul>
        <p class="xs muted" style="margin-top:10px">{{ __('It never clicks “View phone”, never fills forms, and stops if the portal asks you to prove you are human.') }}</p>
    </div>
</section>

<div class="card flush">
    <div class="card-head"><b>{{ __('Signed-in browsers and keys') }}</b>
        <form method="POST" action="{{ route('capture.keys.create') }}" class="row">@csrf
            <input class="input" style="max-width:220px" name="name" required maxlength="80" placeholder="{{ __('Key name, e.g. Office PC') }}" aria-label="{{ __('Key name') }}">
            <button class="btn sm">{{ __('Create key') }}</button>
        </form>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('User') }}</th><th>{{ __('Key') }}</th><th>{{ __('Last used') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($tokens as $t)
            <tr><td><b>{{ $t->name ?: '—' }}</b></td><td>{{ $t->kind === 'key' ? __('Connection key') : __('Signed in') }}</td><td>{{ $t->user?->name }}</td>
                <td><code>{{ $t->prefix }}…</code></td><td>{{ $t->last_used_at ? $t->last_used_at->diffForHumans() : __('Never') }}</td>
                <td class="nowrap"><form method="POST" action="{{ route('capture.keys.revoke', $t) }}">@csrf<button class="btn sm ghost" data-confirm="{{ __('Sign this browser out?') }}">{{ $t->kind === 'key' ? __('Revoke') : __('Sign out') }}</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="empty">{{ __('No browsers connected yet.') }}</td></tr>
        @endforelse
        </tbody></table></div>
</div>

@if(auth()->user()->isOwner())
<form class="card" method="POST" action="{{ route('capture.settings') }}">@csrf
    <div class="card-head"><b>{{ __('Capture settings') }}</b><span class="small muted">{{ __(':n captured this month', ['n' => $sub['used']]) }}</span></div>
    <div class="grid g3">
        <x-field name="capture_monthly_limit" type="number" :label="__('New listings per month (blank = no limit)')" :value="$limit" min="0"/>
        <x-field name="capture_delay" type="number" :label="__('Seconds to wait between pages')" :value="$delay" min="3" max="60" required/>
        <x-field name="capture_max_pages" type="number" :label="__('Most pages in one capture')" :value="$maxPages" min="1" max="50" required/>
    </div>
    <button class="btn primary" style="margin-top:12px">{{ __('Save') }}</button>
</form>
@endif
@endsection
