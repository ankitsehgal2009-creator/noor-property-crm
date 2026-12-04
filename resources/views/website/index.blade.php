@extends('layouts.app')
@section('actions')<a href="{{ route('website.plugin', ['with_key' => 1]) }}" class="btn primary"><x-icon name="download" :size="18"/>{{ __('Download plugin') }}</a>@endsection
@section('content')
@if($newKey)
<div class="card" style="border-color:var(--accent)">
    <div class="card-head"><b>{{ __('Your new website key') }}</b><span class="chip">{{ __('shown once') }}</span></div>
    <div class="row"><input class="input" style="font-family:monospace;flex:1" value="{{ $newKey }}" readonly aria-label="{{ __('Website key') }}"><button type="button" class="btn sm" data-copy="{{ $newKey }}" data-copied="{{ __('Copied') }}">{{ __('Copy') }}</button></div>
    <p class="small muted">{{ __('Paste it in WordPress → NOOR Property → Connection, with your CRM address :u', ['u' => url('/')]) }}</p>
</div>
@endif
<section class="grid g2">
    <div class="card stack">
        <div class="row between"><h2>{{ __('1. Install the plugin') }}</h2><span class="chip">v{{ $version }}</span></div>
        <ol class="small" style="padding-left:18px;margin:0;line-height:1.75">
            <li>{{ __('Click “Download plugin”. This copy already has your CRM address and a new key inside.') }}</li>
            <li>{{ __('In WordPress go to Plugins → Add New → Upload Plugin, choose the zip and activate it.') }}</li>
            <li>{{ __('Open NOOR Property in the WordPress menu and press “Test connection”.') }}</li>
            <li>{{ __('Pages for Properties, a property and areas are made for you. Edit them with Divi like any page.') }}</li>
        </ol>
        <p class="xs muted" style="margin:0">{{ __('Works with Divi 4 and Divi 5 (Theme Builder headers and footers stay), Elementor, Gutenberg and any theme. Photos stay watermarked and served from the CRM.') }}</p>
    </div>
    <div class="card stack">
        <h2>{{ __('2. Build pages in Divi') }}</h2>
        <p class="small" style="margin:0">{{ __('Use the NOOR modules in the Divi builder, or paste a shortcode in any Text / Code module:') }}</p>
        <div class="table-wrap"><table class="table small">
            <tr><td><code>[noor_properties]</code></td><td>{{ __('Grid of listings. Options: type, purpose, sector, featured, limit, columns, sort') }}</td></tr>
            <tr><td><code>[noor_search]</code></td><td>{{ __('Search bar (type, area, budget, BHK)') }}</td></tr>
            <tr><td><code>[noor_property]</code></td><td>{{ __('Full property page (gallery, price breakdown, enquiry)') }}</td></tr>
            <tr><td><code>[noor_enquiry]</code></td><td>{{ __('Enquiry form – saves straight into All leads') }}</td></tr>
            <tr><td><code>[noor_areas]</code></td><td>{{ __('List of areas / sectors with counts') }}</td></tr>
            <tr><td><code>[noor_field name="price"]</code></td><td>{{ __('One value of the current property for your own Divi layout') }}</td></tr>
            <tr><td><code>[noor_business name="phone"]</code></td><td>{{ __('Business phone, WhatsApp, address, RERA…') }}</td></tr>
        </table></div>
    </div>
</section>

<div class="card flush">
    <div class="card-head"><b>{{ __('Website keys') }}</b>
        <form method="POST" action="{{ route('website.keys.create') }}" class="row">@csrf
            <input class="input" style="max-width:180px" name="name" required maxlength="80" placeholder="{{ __('Name, e.g. Main site') }}" aria-label="{{ __('Key name') }}">
            <input class="input" style="max-width:220px" name="site_url" type="url" placeholder="https://www.yoursite.in" aria-label="{{ __('Website address') }}">
            <button class="btn sm">{{ __('Create key') }}</button>
        </form>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Website') }}</th><th>{{ __('Key') }}</th><th>{{ __('Last used') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($keys as $k)
            <tr><td><b>{{ $k->name }}</b></td><td>@if($k->site_url)<a href="{{ $k->site_url }}" target="_blank" rel="noopener">{{ parse_url($k->site_url, PHP_URL_HOST) }}</a>@else<span class="muted">{{ __('Not connected yet') }}</span>@endif</td>
                <td><code>{{ $k->prefix }}…</code></td><td>{{ $k->last_used_at ? $k->last_used_at->diffForHumans() : __('Never') }}</td>
                <td class="nowrap"><form method="POST" action="{{ route('website.keys.revoke', $k) }}">@csrf<button class="btn sm ghost" data-confirm="{{ __('Revoke this key? That website stops showing listings.') }}">{{ __('Revoke') }}</button></form></td></tr>
        @empty
            <tr><td colspan="5" class="empty">{{ __('No website connected yet.') }}</td></tr>
        @endforelse
        </tbody></table></div>
</div>
<p class="xs muted">{{ __('Listings marked “Show on website” and not drafts appear on the site. Changes in the CRM show on WordPress within a minute.') }}</p>
@endsection
