@extends('layouts.app')
@section('content')
@php $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d); @endphp
<nav class="tabs" aria-label="{{ __('Settings sections') }}">@foreach($tabs as $k => $v)<a href="{{ route('settings.index', $k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ __($v) }}</a>@endforeach</nav>

@if($tab === 'business')
<form method="POST" action="{{ route('settings.save', 'business') }}" enctype="multipart/form-data" class="card stack">@csrf
    <div class="form-grid">
        <x-field name="business_name" :label="__('Business name')" :value="$S('business_name', 'NOOR Property')" required/>
        <x-field name="business_short" :label="__('Short name (app icon)')" :value="$S('business_short')"/>
        <x-field name="business_phone" type="tel" :label="__('Phone')" :value="$S('business_phone')"/>
        <x-field name="business_whatsapp" type="tel" :label="__('WhatsApp number')" :value="$S('business_whatsapp')"/>
        <x-field name="business_email" type="email" :label="__('Email')" :value="$S('business_email')"/>
        <x-field name="business_city" :label="__('City')" :value="$S('business_city', 'New Chandigarh')"/>
        <x-field name="business_address" :label="__('Office address')" :value="$S('business_address')" class="wide"/>
        <x-field name="business_lat" type="number" step="any" :label="__('Office latitude')" :value="$S('business_lat')"/>
        <x-field name="business_lng" type="number" step="any" :label="__('Office longitude')" :value="$S('business_lng')"/>
        <x-field name="rera_number" :label="__('RERA agent registration no.')" :value="$S('rera_number')"/>
        <x-field name="default_commission_pct" type="number" step="any" :label="__('Default commission %')" :value="$S('default_commission_pct', 1)"/>
        <x-field name="default_locale" :label="__('Default language')" :value="$S('default_locale', 'en')" :options="['en' => 'English', 'hi' => 'हिन्दी']"/>
        <x-field name="brand_color" type="color" :label="__('Brand colour (posters)')" :value="$S('brand_color', '#E8792B')"/>
        <label class="field"><span>{{ __('Logo') }}</span><input type="file" name="logo" accept="image/*">@if($S('logo'))<img src="{{ asset('storage/'.$S('logo')) }}" alt="" style="height:48px;width:auto;margin-top:6px">@endif</label>
    </div>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@elseif($tab === 'website')
<form method="POST" action="{{ route('settings.save', 'website') }}" class="card stack">@csrf
    <div class="form-grid">
        <x-field name="site_tagline" :label="__('Home page headline (English)')" :value="$S('site_tagline')" class="wide"/>
        <x-field name="site_tagline_hi" :label="__('Home page headline (Hindi)')" :value="$S('site_tagline_hi')" class="wide"/>
        <x-field name="site_about" type="textarea" :label="__('About us (English)')" :value="$S('site_about')" class="wide"/>
        <x-field name="site_about_hi" type="textarea" :label="__('About us (Hindi)')" :value="$S('site_about_hi')" class="wide"/>
        <x-check name="site_show_prices" :label="__('Show prices on the website (otherwise “Call for price”)')" :checked="$S('site_show_prices', true)"/>
        <x-check name="seo_auto" :label="__('Fill SEO titles, descriptions and alt text automatically')" :checked="$S('seo_auto', true)"/>
        <x-check name="seo_require_approval" :label="__('AI descriptions need my approval before they show')" :checked="$S('seo_require_approval', true)"/>
        <x-field name="share_link_days" type="number" :label="__('Client links expire after (days)')" :value="$S('share_link_days', 30)"/>
        <x-field name="site_instagram" type="url" :label="__('Instagram link')" :value="$S('site_instagram')"/>
        <x-field name="site_facebook" type="url" :label="__('Facebook link')" :value="$S('site_facebook')"/>
        <x-field name="site_youtube" type="url" :label="__('YouTube link')" :value="$S('site_youtube')"/>
        <x-field name="google_analytics_id" :label="__('Google Analytics ID')" :value="$S('google_analytics_id')" placeholder="G-XXXXXXX"/>
        <x-field name="gsc_verification" :label="__('Google Search Console code')" :value="$S('gsc_verification')"/>
    </div>
    <div class="form-actions"><a href="{{ route('public.home') }}" target="_blank" class="btn">{{ __('Open website') }}</a><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@elseif($tab === 'watermark')
<form method="POST" action="{{ route('settings.save', 'watermark') }}" enctype="multipart/form-data" class="card stack">@csrf
    <div class="form-grid">
        <x-check name="watermark_enabled" :label="__('Watermark every uploaded photo')" :checked="$S('watermark_enabled', true)"/>
        <x-field name="watermark_text" :label="__('Watermark text')" :value="$S('watermark_text', $S('business_name', 'NOOR Property'))"/>
        <x-field name="watermark_position" :label="__('Position')" :value="$S('watermark_position', 'bottom_right')" :options="['bottom_right' => __('Bottom right'), 'bottom_left' => __('Bottom left'), 'top_right' => __('Top right'), 'top_left' => __('Top left'), 'center' => __('Center'), 'tiled' => __('Tiled across photo')]"/>
        <x-field name="watermark_opacity" type="number" :label="__('Opacity %')" :value="$S('watermark_opacity', 60)" min="5" max="100"/>
        <x-field name="watermark_size" type="number" :label="__('Size (% of photo width)')" :value="$S('watermark_size', 22)" min="8" max="60"/>
        <label class="field"><span>{{ __('Logo watermark (PNG with transparent background, optional)') }}</span><input type="file" name="watermark_logo" accept="image/png">@if($S('watermark_logo'))<img src="{{ asset('storage/'.$S('watermark_logo')) }}" alt="" style="height:40px;width:auto;margin-top:6px"><x-check name="remove_watermark_logo" :label="__('Remove logo, use text')"/>@endif</label>
    </div>
    <p class="xs muted" style="margin:0">{{ __('Applies to new uploads. Originals are kept privately and never shown on the website. A watermark discourages copying but cannot fully stop it.') }}</p>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@elseif($tab === 'users')
<section class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>@foreach($users as $u)<tr><td><b>{{ $u->name }}</b><div class="xs muted">{{ $u->phone }}</div></td><td>{{ $u->email }}</td><td>{{ __($u->role) }}</td><td class="muted">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td><td><span class="chip {{ $u->active ? 'ok' : 'grey' }}">{{ $u->active ? __('Active') : __('Off') }}</span></td>
        <td><a href="#u{{ $u->id }}" data-open="u{{ $u->id }}" class="btn sm">{{ __('Edit') }}</a></td></tr>@endforeach</tbody>
</table></div></section>
<a href="#new" data-open="u0" class="btn primary" style="align-self:flex-start"><x-icon name="plus" :size="18"/>{{ __('Add login') }}</a>
@foreach($users->push(new \App\Models\User(['role' => 'staff', 'active' => true])) as $u)
<dialog id="u{{ $u->id ?? 0 }}"><form class="dlg stack" method="POST" action="{{ route('settings.users.save') }}">@csrf
    <input type="hidden" name="id" value="{{ $u->id }}">
    <h2>{{ $u->exists ? $u->name : __('Add login') }}</h2>
    <div class="grid g2">
        <x-field name="name" :label="__('Name')" :value="$u->name" required/>
        <x-field name="email" type="email" :label="__('Email')" :value="$u->email" required/>
        <x-field name="phone" type="tel" :label="__('Phone')" :value="$u->phone"/>
        <x-field name="role" :label="__('Role')" :value="$u->role" :options="['owner' => __('Owner (sees everything)'), 'staff' => __('Staff (own leads)'), 'telecaller' => __('Telecaller (add and call leads)'), 'partner' => __('Channel partner')]"/>
        <x-field name="commission_pct" type="number" step="any" :label="__('Commission %')" :value="$u->commission_pct"/>
        <x-field name="password" type="password" :label="$u->exists ? __('New password (optional)') : __('Password (leave empty to create one)')" autocomplete="new-password"/>
        <x-check name="active" :label="__('Can log in')" :checked="$u->active ?? true"/>
    </div>
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Save') }}</button></div>
</form></dialog>
@endforeach
@elseif($tab === 'templates')
<p class="small muted" style="margin:0">{{ __('Click-to-chat messages can use {name}, {property}, {price}, {link}, {broker}.') }} {{ __('Templates for the WhatsApp API use numbered placeholders') }} <code>@{{1}}</code>, <code>@{{2}}</code> {{ __('and must be approved by Meta.') }}</p>
<div class="grid g2">
    @foreach($templates->push(new \App\Models\WhatsappTemplate(['language' => 'en', 'category' => 'utility'])) as $t)
    <form method="POST" action="{{ route('settings.templates.save') }}" class="card stack">@csrf
        <input type="hidden" name="id" value="{{ $t->id }}">
        <div class="row between"><h3>{{ $t->exists ? \Illuminate\Support\Str::headline($t->name) : __('New template') }}</h3>@if($t->exists)<span class="chip {{ $t->meta_status === 'approved' ? 'ok' : ($t->meta_status === 'rejected' ? 'bad' : 'grey') }}">{{ __($t->meta_status) }}</span>@endif</div>
        <div class="grid g3"><x-field name="name" :label="__('Name (a-z, _)')" :value="$t->name" required pattern="[a-z0-9_]+"/><x-field name="language" :label="__('Language')" :value="$t->language" :options="['en' => 'English', 'hi' => 'हिन्दी']"/><x-field name="category" :label="__('Category')" :value="$t->category" :options="['utility' => __('Utility'), 'marketing' => __('Marketing'), 'authentication' => __('Authentication')]"/></div>
        <x-field name="body" type="textarea" :label="__('Message')" :value="$t->body" rows="4" required/>
        @if($t->rejection_reason)<div class="error">{{ $t->rejection_reason }}</div>@endif
        <div class="form-actions">
            @if($t->exists)<button form="dt{{ $t->id }}" class="btn ghost sm" data-confirm="{{ __('Delete template?') }}">{{ __('Delete') }}</button>@endif
            <label class="field check" style="min-height:0"><input type="checkbox" name="submit" value="1"> <span class="small">{{ __('Submit to Meta for approval') }}</span></label>
            <button class="btn primary sm">{{ __('Save') }}</button>
        </div>
    </form>
    @if($t->exists)<form id="dt{{ $t->id }}" method="POST" action="{{ route('settings.templates.delete', $t) }}">@csrf @method('DELETE')</form>@endif
    @endforeach
</div>
@elseif($tab === 'rates')
<div class="alert info small">{{ __('Circle rates and stamp duty change from time to time and differ by area and buyer. Enter the current official figures here; the calculators use them. Use area name "Default" for rates that apply everywhere.') }}</div>
<section class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Area') }}</th><th>{{ __('Property type') }}</th><th>{{ __('Buyer') }}</th><th class="num">{{ __('Value') }}</th><th>{{ __('From') }}</th><th></th></tr></thead>
    <tbody>@forelse($rates as $r)<tr><td>{{ __($r->kind) }}</td><td>{{ $r->area_name }}</td><td>{{ $r->property_type ? __($r->property_type) : '—' }}</td><td>{{ $r->buyer_category ? __($r->buyer_category) : '—' }}</td>
        <td class="num">{{ $r->kind === 'circle' ? \App\Support\Money::inr($r->value).' / '.\App\Support\Area::label($r->unit ?: 'sqyd') : $r->value.'%'.($r->fixed_fee > 0 ? ' + '.\App\Support\Money::inr($r->fixed_fee) : '') }}</td>
        <td class="muted">{{ $r->effective_from?->format('d M Y') }}</td><td><form method="POST" action="{{ route('settings.rates.delete', $r) }}">@csrf @method('DELETE')<button class="btn sm ghost" data-confirm="{{ __('Delete?') }}">×</button></form></td></tr>@empty<tr><td colspan="7" class="empty">{{ __('No rates saved yet.') }}</td></tr>@endforelse</tbody>
</table></div></section>
<form method="POST" action="{{ route('settings.rates.save') }}" class="card stack">@csrf
    <h2>{{ __('Add rate') }}</h2>
    <div class="form-grid">
        <x-field name="kind" :label="__('Kind')" :options="['circle' => __('Circle rate (₹ per unit)'), 'stamp' => __('Stamp duty (%)'), 'registration' => __('Registration fee (%)')]"/>
        <x-field name="area_name" :label="__('Area / sector')" value="Default" required/>
        <x-field name="property_type" :label="__('Property type')" :options="collect(\App\Models\Property::TYPES)->mapWithKeys(fn($t) => [$t => __($t)])" :empty="__('All')"/>
        <x-field name="buyer_category" :label="__('Buyer')" :options="['any' => __('Any'), 'male' => __('Male'), 'female' => __('Female'), 'joint' => __('Joint')]"/>
        <x-field name="value" type="number" step="any" :label="__('Value')" required/>
        <x-field name="unit" :label="__('Unit (circle rate)')" :options="collect($units)->mapWithKeys(fn($v, $k) => [$k => \App\Support\Area::label($k)])"/>
        <x-field name="fixed_fee" type="number" step="any" :label="__('Fixed fee (₹)')"/>
        <x-field name="effective_from" type="date" :label="__('Effective from')"/>
        <x-field name="note" :label="__('Source / note')" class="wide"/>
    </div>
    <div class="form-actions"><button class="btn primary">{{ __('Add rate') }}</button></div>
</form>
@elseif($tab === 'units')
<form method="POST" action="{{ route('settings.save', 'units') }}" class="card stack" style="max-width:640px">@csrf
    <p class="small muted" style="margin:0">{{ __('How many square feet is one unit? Marla and bigha differ by region, so set the values used in your area.') }}</p>
    <div class="grid g2">@foreach($units as $k => $v)<x-field :name="'area_units['.$k.']'" type="number" step="any" :label="__('1 :u = sq ft', ['u' => \App\Support\Area::label($k)])" :value="$v" :readonly="$k === 'sqft'"/>@endforeach</div>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@elseif($tab === 'notifications')
<form method="POST" action="{{ route('settings.save', 'notifications') }}" class="card stack" style="max-width:760px">@csrf
    <div class="form-grid">
        <x-field name="payment_reminder_days" type="number" :label="__('Remind about client payments (days before)')" :value="$S('payment_reminder_days', 3)"/>
        <x-field name="digest_time" type="time" :label="__('Daily digest time')" :value="$S('digest_time', '08:00')"/>
        <x-check name="digest_email" :label="__('Send daily digest by email')" :checked="$S('digest_email', true)"/>
        <x-check name="digest_whatsapp" :label="__('Send daily digest on WhatsApp (needs API + template)')" :checked="$S('digest_whatsapp', false)"/>
        <x-field name="digest_template" :label="__('WhatsApp digest template name')" :value="$S('digest_template', 'daily_digest')"/>
        <x-check name="posts_need_approval" :label="__('Social posts need my approval')" :checked="$S('posts_need_approval', true)"/>
    </div>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@elseif($tab === 'security')
<form method="POST" action="{{ route('settings.save', 'security') }}" class="card stack" style="max-width:760px">@csrf
    <x-check name="staff_see_owner_phone" :label="__('Staff can see property owner phone numbers')" :checked="$S('staff_see_owner_phone', false)"/>
    <x-check name="staff_can_export" :label="__('Staff can export leads (not recommended)')" :checked="$S('staff_can_export', false)"/>
    <x-check name="wa_require_opt_in" :label="__('Only send WhatsApp templates to leads who agreed')" :checked="$S('wa_require_opt_in', true)"/>
    <p class="xs muted" style="margin:0">{{ __('Every login, export, deletion and setting change is recorded in the audit log.') }}</p>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
@endif
@endsection
