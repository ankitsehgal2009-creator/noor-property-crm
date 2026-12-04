@extends('layouts.app')
@section('content')
@php
    $S = fn($k, $d = null) => $platform ? \App\Models\Setting::platform($k, $d) : \App\Models\Setting::get($k, $d);
    $own = fn($k, $d = null) => $platform ? \App\Models\Setting::platform($k, $d) : \App\Models\Setting::own($k, $d);
    $lines = fn($arr) => collect((array) $arr)->map(fn($v, $k) => $k.' = '.$v)->implode("\n");
    $img = fn($k) => $S($k) ? asset('storage/'.$S($k)) : null;
    $fonts = array_keys(\App\Support\Branding::FONTS); $hfonts = array_keys(\App\Support\Branding::HINDI_FONTS);
@endphp
<form method="POST" action="{{ route('branding.save') }}" enctype="multipart/form-data" class="brand-layout" id="brandForm">@csrf
<div class="stack">
    <section class="card stack">
        <h2>{{ __('Names') }}</h2>
        <div class="form-grid">
            <x-field name="brand_app_name" :label="__('App name')" :value="$own('brand_app_name')" :placeholder="\App\Support\Branding::appName()" data-live="name"/>
            <x-field name="brand_short_name" :label="__('Short name (phone icon)')" :value="$own('brand_short_name')" maxlength="20"/>
            <x-field name="brand_tagline" :label="__('Tagline under the name')" :value="$own('brand_tagline')" :placeholder="__('Property CRM')" data-live="tagline"/>
            <x-field name="brand_footer_text" :label="__('Footer text')" :value="$own('brand_footer_text')" :placeholder="__('e.g. RERA PBRERA-SAS79-REA1234')"/>
            <x-field name="brand_support_phone" :label="__('Help phone for your staff')" :value="$own('brand_support_phone')"/>
            <x-field name="brand_support_email" type="email" :label="__('Help email for your staff')" :value="$own('brand_support_email')"/>
        </div>
    </section>

    <section class="card stack">
        <h2>{{ __('Logo and pictures') }}</h2>
        <div class="form-grid">
            @foreach(['logo' => [__('Logo'), __('Square, at least 256 px. Used in the menu, login, website and phone icon.')], 'favicon' => [__('Browser tab icon'), __('Square PNG, 64 px or more. Uses the logo if empty.')], 'brand_login_bg' => [__('Login page background'), __('Wide photo, 1600 px or more.')]] as $k => [$label, $hint])
                <label class="field"><span>{{ $label }}</span>
                    @if($img($k))<span class="row" style="gap:8px"><img src="{{ $img($k) }}" alt="" style="height:44px;max-width:120px;object-fit:contain;border-radius:8px;background:#fff"><label class="xs"><input type="checkbox" name="remove_{{ $k }}" value="1"> {{ __('Remove') }}</label></span>@endif
                    <input type="file" name="{{ $k }}" accept="image/*" @if($k === 'logo') data-live="logo" @endif><span class="hint">{{ $hint }}</span></label>
            @endforeach
        </div>
    </section>

    <section class="card stack">
        <h2>{{ __('Text and fonts') }}</h2>
        <div class="form-grid">
            <x-field name="brand_font_body" :label="__('Body font')" :options="array_combine($fonts, $fonts)" :value="$own('brand_font_body', 'Plus Jakarta Sans')" data-live="font-body"/>
            <x-field name="brand_font_head" :label="__('Heading font')" :options="array_combine($fonts, $fonts)" :value="$own('brand_font_head')" :empty="__('Same as body')" data-live="font-head"/>
            <x-field name="brand_font_hindi" :label="__('Hindi font')" :options="array_combine($hfonts, $hfonts)" :value="$own('brand_font_hindi', 'Noto Sans Devanagari')"/>
            <x-field name="brand_weight" :label="__('Text weight')" :options="['300' => __('Light'), '400' => __('Normal'), '500' => __('Medium')]" :value="$own('brand_weight', '400')" data-live="weight"/>
            <label class="field"><span>{{ __('Text size') }} · <b data-out="fs">{{ $own('brand_font_size', 15) }}px</b></span><input type="range" name="brand_font_size" min="12" max="20" step="1" value="{{ $own('brand_font_size', 15) }}" data-live="fs"></label>
            <label class="field"><span>{{ __('Heading size') }} · <b data-out="hs">{{ $own('brand_head_scale', 1) }}×</b></span><input type="range" name="brand_head_scale" min="0.8" max="1.5" step="0.05" value="{{ $own('brand_head_scale', 1) }}" data-live="hs"></label>
        </div>
    </section>

    <section class="card stack">
        <h2>{{ __('Colours and shape') }}</h2>
        <div class="form-grid">
            <x-field name="theme_default" :label="__('Theme')" :options="collect($themes)->map(fn($t) => __($t['name']))->all()" :value="$own('theme_default', 'frosted')"/>
            <x-field name="accent_default" :label="__('Accent colour')" :options="collect($accents)->map(fn($a) => __($a['name']))->all()" :value="$own('accent_default')" :empty="__('Theme’s own')" data-live="accent-preset"/>
            <label class="field"><span>{{ __('Or pick any colour') }}</span><span class="row" style="gap:8px"><input type="color" value="{{ $own('brand_accent_custom', '#C2560E') }}" data-live="accent" aria-label="{{ __('Colour') }}" style="width:52px;height:40px;padding:2px"><input name="brand_accent_custom" value="{{ $own('brand_accent_custom') }}" placeholder="#C2560E" style="flex:1" data-live="accent-text"></span><span class="hint">{{ __('Leave empty to use the accent above.') }}</span></label>
            <x-field name="nav_style_default" :label="__('Phone menu style')" :options="collect($navs)->map(fn($n) => __($n))->all()" :value="$own('nav_style_default', 'dock')"/>
            <label class="field"><span>{{ __('Corner roundness') }} · <b data-out="r">{{ $own('brand_radius') !== null ? $own('brand_radius').'px' : __('theme') }}</b></span><input type="range" name="brand_radius" min="0" max="32" step="1" value="{{ $own('brand_radius', 20) }}" data-live="r"><label class="xs"><input type="checkbox" id="radiusTheme" @checked($own('brand_radius') === null)> {{ __('Use the theme’s corners') }}</label></label>
        </div>
        <p class="xs muted" style="margin:0">{{ __('More theme switches (which themes staff may pick, dark mode, website colours) are in Admin portal → Themes.') }}</p>
    </section>

    <section class="card stack">
        <h2>{{ __('Login page') }}</h2>
        <div class="form-grid">
            <x-field name="brand_login_title" :label="__('Title')" :value="$own('brand_login_title')" :placeholder="__('Log in')"/>
            <x-field name="brand_login_text" :label="__('Message')" :value="$own('brand_login_text')" :placeholder="__('Owner, staff and partner logins all start here.')"/>
        </div>
        @if($canHideCredit)<x-check name="brand_hide_credit" :label="__('Hide the developer credit (white label)')" :checked="$own('brand_hide_credit')"/>@endif
    </section>

    <section class="card stack">
        <h2>{{ __('Change any wording') }}</h2>
        <p class="small muted" style="margin:0">{!! __('One per line: <b>text shown now = your text</b>. Example: <code>All leads = Enquiries</code> or <code>Inventory = Properties</code>. Works for menus, buttons and messages.') !!}</p>
        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <x-field name="text_en" type="textarea" rows="8" :label="__('English')" :value="$lines($own('brand_text_en', []))" placeholder="All leads = Enquiries&#10;Site visits = Property visits"/>
            <x-field name="text_hi" type="textarea" rows="8" :label="__('Hindi')" :value="$lines($own('brand_text_hi', []))" placeholder="सभी लीड = सभी पूछताछ"/>
        </div>
    </section>

    @if($canCss)
    <section class="card stack">
        <h2>{{ __('Custom CSS (advanced)') }}</h2>
        <x-field name="brand_custom_css" type="textarea" rows="6" :label="__('Added after the app’s own styles')" :value="$own('brand_custom_css')" placeholder=".kpi .value{color:var(--accent)}" style="font-family:monospace"/>
    </section>
    @endif

    <div class="row"><button class="btn primary">{{ __('Save branding') }}</button>
        <button class="btn ghost" form="resetForm" data-confirm="{{ __('Remove all your branding and use the defaults?') }}">{{ __('Reset to defaults') }}</button></div>
</div>

<aside class="brand-preview" aria-label="{{ __('Preview') }}">
    <div class="card stack" id="pv">
        <span class="xs muted">{{ __('Live preview') }}</span>
        <div class="brand" style="padding:0"><span class="brand-mark" id="pvMark">@if(\App\Support\Branding::logo())<img src="{{ \App\Support\Branding::logo() }}" alt="">@else{{ mb_substr(\App\Support\Branding::appName(), 0, 1) }}@endif</span><div><b id="pvName">{{ \App\Support\Branding::appName() }}</b><span id="pvTag">{{ $S('brand_tagline') ?: __('Property CRM') }}</span></div></div>
        <h1 style="margin:6px 0 0">{{ __('Good morning') }}</h1>
        <p class="small muted" style="margin:0">{{ __('6 follow-ups due today · 2 site visits') }}</p>
        <div class="card kpi" style="box-shadow:none"><span class="label">{{ __('New leads this week') }}</span><div class="value">24</div></div>
        <div class="row"><span class="btn primary sm">{{ __('Add lead') }}</span><span class="btn sm">{{ __('Call') }}</span><span class="chip">{{ __('Hot') }}</span></div>
        <p class="small" style="margin:0" lang="hi">नमस्ते! आज की फ़ॉलो-अप सूची तैयार है।</p>
    </div>
</aside>
</form>
<form method="POST" action="{{ route('branding.reset') }}" id="resetForm">@csrf</form>

@push('scripts')
<script>
(function () {
  const root = document.getElementById('pv'), f = document.getElementById('brandForm');
  const fontsLoaded = new Set();
  const loadFont = (name) => { if (!name || name === 'System' || fontsLoaded.has(name)) return; fontsLoaded.add(name);
    const l = document.createElement('link'); l.rel = 'stylesheet'; l.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name).replace(/%20/g, '+') + ':wght@400;600;700;800&display=swap'; document.head.appendChild(l); };
  const stack = (n) => n === 'System' ? 'system-ui,sans-serif' : '"' + n + '",system-ui,sans-serif';
  const set = (k, v) => root.style.setProperty(k, v);
  const accents = @json(collect($accents)->map(fn($a) => $a['c']));
  f.addEventListener('input', (e) => {
    const t = e.target, w = t.dataset.live;
    if (!w) return;
    if (w === 'name') document.getElementById('pvName').textContent = t.value || t.placeholder;
    if (w === 'tagline') document.getElementById('pvTag').textContent = t.value || t.placeholder;
    if (w === 'font-body') { loadFont(t.value); root.style.fontFamily = stack(t.value); }
    if (w === 'font-head') { loadFont(t.value); root.querySelectorAll('h1,b').forEach((h) => h.style.fontFamily = t.value ? stack(t.value) : ''); }
    if (w === 'weight') root.style.fontWeight = t.value;
    if (w === 'fs') { root.style.fontSize = t.value + 'px'; f.querySelector('[data-out=fs]').textContent = t.value + 'px'; root.querySelectorAll('h1').forEach((h) => h.style.fontSize = (t.value * 1.6 * (f.brand_head_scale.value)) + 'px'); }
    if (w === 'hs') { f.querySelector('[data-out=hs]').textContent = t.value + '×'; root.querySelectorAll('h1').forEach((h) => h.style.fontSize = (f.brand_font_size.value * 1.6 * t.value) + 'px'); }
    if (w === 'r') { document.getElementById('radiusTheme').checked = false; set('--radius', t.value + 'px'); root.style.borderRadius = t.value + 'px'; f.querySelector('[data-out=r]').textContent = t.value + 'px'; }
    if (w === 'accent') { f.brand_accent_custom.value = t.value; set('--accent', t.value); set('--accent-bright', t.value); set('--accent-soft', t.value + '26'); }
    if (w === 'accent-text' && /^#[0-9a-f]{6}$/i.test(t.value)) { set('--accent', t.value); set('--accent-bright', t.value); set('--accent-soft', t.value + '26'); }
    if (w === 'accent-preset' && accents[t.value] && !f.brand_accent_custom.value) { set('--accent', accents[t.value]); set('--accent-bright', accents[t.value]); }
  });
  f.querySelector('[data-live=logo]')?.addEventListener('change', (e) => { const file = e.target.files[0]; if (!file) return;
    const img = document.createElement('img'); img.src = URL.createObjectURL(file); img.alt = ''; const m = document.getElementById('pvMark'); m.textContent = ''; m.appendChild(img); });
  f.addEventListener('submit', () => { if (document.getElementById('radiusTheme').checked) f.brand_radius.disabled = true; });
})();
</script>
@endpush
@endsection
