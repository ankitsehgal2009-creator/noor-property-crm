@extends('layouts.app')
@section('content')
@php $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d); $mask = fn($k) => $S($k) ? '••••'.substr((string) $S($k), -4) : ''; @endphp
<nav class="tabs" aria-label="{{ __('Admin sections') }}">@foreach($tabs as $k => $v)<a href="{{ route('admin.index', $k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ __($v) }}</a>@endforeach</nav>

@if($tab === 'overview')
<section class="grid g4">
    <x-kpi :label="__('AI tokens this month')" :value="number_format($usage['tokens'])" :note="$limit ? __(':p% of limit', ['p' => round($usage['tokens'] * 100 / max(1, $limit))]) : __('No limit')"/>
    <x-kpi :label="__('AI cost (estimate)')" :value="\App\Support\Money::inr($usage['cost'])"/>
    <x-kpi :label="__('Leads')" :value="\App\Models\Lead::count()"/>
    <x-kpi :label="__('Properties')" :value="\App\Models\Property::count()"/>
</section>
<section class="card flush"><div class="card-head"><h2>{{ __('System health') }}</h2></div>
    @foreach($health as [$label, $value, $ok])<div class="list-row"><div class="grow"><b>{{ __($label) }}</b></div><span class="small">{{ $value }}</span><span class="chip {{ $ok ? 'ok' : 'wait' }}">{{ $ok ? 'OK' : __('Check') }}</span></div>@endforeach
</section>

@elseif($tab === 'integrations')
<form method="POST" action="{{ route('admin.integrations') }}" class="stack">@csrf
    <section class="card stack">
        <div class="row between"><h2>{{ __('AI providers') }}</h2><button form="t-ai" class="btn sm">{{ __('Test') }}</button></div>
        <p class="xs muted" style="margin:0">{{ __('Keys are stored encrypted. Leave a key field as it is to keep the saved key.') }}</p>
        <div class="form-grid">
            <x-field name="ai_default_provider" :label="__('Default provider')" :value="$S('ai_default_provider', 'claude')" :options="['claude' => 'Claude (Anthropic)', 'openai' => 'ChatGPT (OpenAI)', 'gemini' => 'Gemini (Google)']"/>
            <x-field name="claude_api_key" :label="__('Claude API key')" :value="$mask('claude_api_key')" autocomplete="off"/>
            <x-field name="claude_model" :label="__('Claude model')" :value="$S('claude_model', 'claude-sonnet-4-5')"/>
            <x-field name="openai_api_key" :label="__('OpenAI API key')" :value="$mask('openai_api_key')" autocomplete="off"/>
            <x-field name="openai_model" :label="__('OpenAI model')" :value="$S('openai_model', 'gpt-4o-mini')"/>
            <x-field name="gemini_api_key" :label="__('Gemini API key')" :value="$mask('gemini_api_key')" autocomplete="off"/>
            <x-field name="gemini_model" :label="__('Gemini model')" :value="$S('gemini_model', 'gemini-2.0-flash')"/>
        </div>
    </section>
    <section class="card stack">
        <div class="row between"><h2>WhatsApp</h2><button form="t-wa" class="btn sm">{{ __('Test') }}</button></div>
        <div class="form-grid">
            <x-field name="wa_mode" :label="__('Mode')" :value="$S('wa_mode', 'link')" :options="['link' => __('Click-to-chat links only (free)'), 'cloud' => __('WhatsApp Cloud API (own number)'), 'engage' => __('Sehgal Engage API')]"/>
            <x-field name="wa_phone_number_id" :label="__('Phone number ID')" :value="$S('wa_phone_number_id')"/>
            <x-field name="wa_business_account_id" :label="__('WhatsApp Business Account ID')" :value="$S('wa_business_account_id')"/>
            <x-field name="wa_access_token" :label="__('Access token')" :value="$mask('wa_access_token')" autocomplete="off"/>
            <x-field name="wa_app_secret" :label="__('App secret')" :value="$mask('wa_app_secret')" autocomplete="off"/>
            <x-field name="wa_daily_cap" type="number" :label="__('Max messages per day')" :value="$S('wa_daily_cap', 250)"/>
            <x-field name="wa_campaign_max" type="number" :label="__('Max per campaign send')" :value="$S('wa_campaign_max', 200)"/>
            <x-field name="engage_api_url" type="url" :label="__('Sehgal Engage URL')" :value="$S('engage_api_url')"/>
            <x-field name="engage_api_key" :label="__('Sehgal Engage API key')" :value="$mask('engage_api_key')" autocomplete="off"/>
        </div>
        <div class="small muted">{{ __('Webhook URL') }}: <code>{{ route('webhooks.whatsapp') }}</code> · {{ __('Verify token') }}: <code>{{ $S('webhook_verify_token', __('(saved after first save)')) }}</code></div>
    </section>
    <section class="card stack">
        <div class="row between"><h2>{{ __('Meta (Instagram & Facebook ads, posts, lead forms)') }}</h2><button form="t-meta" class="btn sm">{{ __('Test') }}</button></div>
        <div class="form-grid">
            <x-field name="meta_access_token" :label="__('System user access token')" :value="$mask('meta_access_token')" autocomplete="off"/>
            <x-field name="meta_page_token" :label="__('Page access token (posting)')" :value="$mask('meta_page_token')" autocomplete="off"/>
            <x-field name="meta_app_secret" :label="__('App secret (webhook signature)')" :value="$mask('meta_app_secret')" autocomplete="off"/>
            <x-field name="meta_ad_account_id" :label="__('Ad account ID')" :value="$S('meta_ad_account_id')" placeholder="act_123…"/>
            <x-field name="meta_page_id" :label="__('Facebook Page ID')" :value="$S('meta_page_id')"/>
            <x-field name="meta_instagram_id" :label="__('Instagram business account ID')" :value="$S('meta_instagram_id')"/>
            <x-field name="meta_graph_version" :label="__('Graph API version')" :value="$S('meta_graph_version', 'v21.0')"/>
            <x-field name="ads_daily_cap" type="number" :label="__('Max daily ad budget (₹)')" :value="$S('ads_daily_cap', 2000)"/>
            <x-check name="meta_leads_opt_in" :label="__('Treat Meta lead-form leads as WhatsApp opted-in (only if your form says so)')" :checked="$S('meta_leads_opt_in', false)"/>
        </div>
        <div class="small muted">{{ __('Lead ads webhook') }}: <code>{{ route('webhooks.meta') }}</code></div>
    </section>
    <div class="form-actions"><button class="btn primary">{{ __('Save integrations') }}</button></div>
</form>
<form id="t-ai" method="POST" action="{{ route('admin.test', 'ai') }}">@csrf</form><form id="t-wa" method="POST" action="{{ route('admin.test', 'whatsapp') }}">@csrf</form><form id="t-meta" method="POST" action="{{ route('admin.test', 'meta') }}">@csrf</form>

@elseif($tab === 'ai')
<section class="grid g4">
    <x-kpi :label="__('Tokens this month')" :value="number_format($usage['tokens'])"/>
    <x-kpi :label="__('Estimated cost')" :value="\App\Support\Money::inr($usage['cost'])"/>
    <x-kpi :label="__('Monthly limit')" :value="$limit ? number_format($limit) : __('None')"/>
    <div class="card"><div class="xs muted" style="margin-bottom:6px">{{ __('Limit used') }}</div><div class="bar"><span style="width:{{ $limit ? min(100, $usage['tokens'] * 100 / $limit) : 0 }}%"></span></div><div class="xs muted" style="margin-top:6px">{{ __('Alert at 80%, stop at 100%') }}</div></div>
</section>
<form class="row" method="GET"><select name="provider" class="input" style="max-width:180px" data-autosubmit aria-label="{{ __('Provider') }}"><option value="">{{ __('All providers') }}</option>@foreach(['claude', 'openai', 'gemini', 'mcp'] as $p)<option value="{{ $p }}" @selected(request('provider') === $p)>{{ $p }}</option>@endforeach</select><select name="period" class="input" style="max-width:160px" data-autosubmit aria-label="{{ __('Period') }}"><option value="">{{ __('This month') }}</option><option value="7d" @selected(request('period') === '7d')>{{ __('Last 7 days') }}</option></select></form>
<div class="grid g2">
    <section class="card flush"><div class="card-head"><h2>{{ __('By feature') }}</h2></div><div class="table-wrap"><table class="table">
        <thead><tr><th>{{ __('Feature') }}</th><th>{{ __('Provider') }}</th><th class="num">{{ __('Calls') }}</th><th class="num">{{ __('Tokens') }}</th><th class="num">{{ __('Cost') }}</th></tr></thead>
        <tbody>@forelse($byFeature as $r)<tr><td>{{ __(\App\Services\AiService::FEATURES[$r->feature] ?? $r->feature) }}</td><td>{{ $r->provider }}</td><td class="num">{{ $r->calls }}</td><td class="num">{{ number_format($r->tokens) }}</td><td class="num">{{ \App\Support\Money::inr($r->cost) }}</td></tr>@empty<tr><td colspan="5" class="empty">{{ __('No AI usage yet.') }}</td></tr>@endforelse</tbody>
    </table></div></section>
    <section class="card flush"><div class="card-head"><h2>{{ __('By user') }}</h2></div><div class="table-wrap"><table class="table">
        <thead><tr><th>{{ __('User') }}</th><th class="num">{{ __('Calls') }}</th><th class="num">{{ __('Tokens') }}</th><th class="num">{{ __('Cost') }}</th></tr></thead>
        <tbody>@forelse($byUser as $r)<tr><td>{{ $r->user?->name ?? __('System / automation') }}</td><td class="num">{{ $r->calls }}</td><td class="num">{{ number_format($r->tokens) }}</td><td class="num">{{ \App\Support\Money::inr($r->cost) }}</td></tr>@empty<tr><td colspan="4" class="empty">—</td></tr>@endforelse</tbody>
    </table></div></section>
</div>
<form method="POST" action="{{ route('admin.ai') }}" class="card stack">@csrf
    <h2>{{ __('Limits and routing') }}</h2>
    <div class="form-grid">
        <x-field name="ai_monthly_token_limit" type="number" :label="__('Monthly token limit (0 = no limit)')" :value="$S('ai_monthly_token_limit', 2000000)"/>
        <x-check name="ai_fallback" :label="__('If one provider fails, try the next')" :checked="$S('ai_fallback', true)"/>
    </div>
    <h3>{{ __('Provider per feature') }}</h3>
    <div class="form-grid">@foreach(\App\Services\AiService::FEATURES as $k => $label)@if($k !== 'mcp')<x-field :name="'providers['.$k.']'" :label="__($label)" :value="($S('ai_feature_providers', []))[$k] ?? ''" :options="['claude' => 'Claude', 'openai' => 'ChatGPT', 'gemini' => 'Gemini']" :empty="__('Default')"/>@endif @endforeach</div>
    <h3>{{ __('Price per 1 million tokens (₹, input / output) for cost estimates') }}</h3>
    @php $prices = ((array) $S('ai_prices', [])) + \App\Services\AiService::DEFAULT_PRICES; @endphp
    <div class="form-grid">@foreach($prices as $p => $v)<div class="field"><span>{{ $p }}</span><div class="row" style="flex-wrap:nowrap"><input name="prices[{{ $p }}][0]" type="number" step="any" value="{{ $v[0] }}" aria-label="{{ $p }} input"><input name="prices[{{ $p }}][1]" type="number" step="any" value="{{ $v[1] }}" aria-label="{{ $p }} output"></div></div>@endforeach</div>
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>
<section class="card flush"><div class="card-head"><h2>{{ __('Recent AI calls') }}</h2></div><div class="table-wrap"><table class="table">
    <tbody>@foreach($recent as $r)<tr><td class="muted nowrap">{{ $r->created_at->format('d M H:i') }}</td><td>{{ $r->user?->name ?? '—' }}</td><td>{{ __(\App\Services\AiService::FEATURES[$r->feature] ?? $r->feature) }}</td><td>{{ $r->provider }} {{ $r->model }}</td><td class="num">{{ $r->input_tokens + $r->output_tokens }}</td><td>@unless($r->success)<span class="chip bad" title="{{ $r->error }}">{{ __('Failed') }}</span>@endunless</td></tr>@endforeach</tbody>
</table></div></section>

@elseif($tab === 'themes')
<form method="POST" action="{{ route('admin.themes') }}" class="stack">@csrf
    <section class="card stack">
        <h2>{{ __('Default theme') }}</h2>
        @php $enabled = array_keys(\App\Support\Theme::enabledThemes()); $def = $S('theme_default', 'frosted'); @endphp
        <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
            @foreach(\App\Support\Theme::THEMES as $k => $t)
                <label class="card" style="padding:10px;cursor:pointer;{{ $def === $k ? 'outline:3px solid var(--accent-bright)' : '' }}">
                    <div style="height:70px;border-radius:12px;background:{{ $t['bg'] }};padding:8px;display:flex;gap:6px">
                        <div style="width:18px;border-radius:6px;background:{{ $t['side'] }};border:1px solid {{ $t['border'] }}"></div>
                        <div style="flex:1;border-radius:6px;background:{{ $t['surface'] }};border:1px solid {{ $t['border'] }}"></div>
                    </div>
                    <div class="row between" style="margin-top:8px"><span class="field check" style="min-height:0"><input type="radio" name="theme_default" value="{{ $k }}" @checked($def === $k)> <b class="small">{{ __($t['name']) }}</b></span>
                    <span class="field check" style="min-height:0" title="{{ __('Offered to brokers') }}"><input type="checkbox" name="themes_enabled[]" value="{{ $k }}" @checked(in_array($k, $enabled))> <span class="xs">{{ __('Offer') }}</span></span></div>
                </label>
            @endforeach
        </div>
    </section>
    <section class="card stack">
        <div class="form-grid">
            <x-field name="accent_default" :label="__('Default accent colour')" :value="$S('accent_default')" :options="collect(\App\Support\Theme::ACCENTS)->map(fn($a) => __($a['name']))" :empty="__('Theme\'s own accent')"/>
            <x-field name="nav_style_default" :label="__('Default phone menu style')" :value="$S('nav_style_default', 'dock')" :options="collect(\App\Support\Theme::NAV_STYLES)->map(fn($n) => __($n))"/>
        </div>
        <div class="row">@foreach(\App\Support\Theme::ACCENTS as $k => $a)<span class="chip" style="background:{{ $a['soft'] }};color:{{ $a['ink'] }}"><span style="width:12px;height:12px;border-radius:50%;background:{{ $a['c'] }};display:inline-block"></span>{{ __($a['name']) }}</span>@endforeach</div>
        <h3>{{ __('Permissions') }}</h3>
        <x-check name="theme_user_choice" :label="__('Brokers can pick their own theme')" :checked="$S('theme_user_choice', true)"/>
        <x-check name="accent_user_choice" :label="__('Brokers can change the accent colour')" :checked="$S('accent_user_choice', true)"/>
        <x-check name="theme_staff_choice" :label="__('Staff can pick their own theme')" :checked="$S('theme_staff_choice', false)"/>
        <x-check name="theme_follow_system" :label="__('Follow the phone\'s dark mode')" :checked="$S('theme_follow_system', true)"/>
        <x-check name="theme_public_site" :label="__('Use the accent colour on the public website')" :checked="$S('theme_public_site', false)"/>
    </section>
    <div class="form-actions"><button class="btn primary">{{ __('Save theme settings') }}</button></div>
</form>

@elseif($tab === 'features')
<form method="POST" action="{{ route('admin.features') }}" class="card stack" style="max-width:720px">@csrf
    <p class="small muted" style="margin:0">{{ __('Switch modules on or off for this broker. Switched-off modules disappear from the menu.') }}</p>
    @foreach(\App\Support\Feature::ALL as $k => $label)
        <label class="field check"><input type="checkbox" name="features[]" value="{{ $k }}" @checked(\App\Support\Feature::on($k))> <span>{{ __($label) }}</span></label>
    @endforeach
    <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
</form>

@elseif($tab === 'mcp')
@if(session('mcp_token'))
    <div class="alert ok"><div>{{ __('New token (copy now, shown once):') }}</div><code style="word-break:break-all">{{ session('mcp_token') }}</code> <button class="btn sm" data-copy="{{ session('mcp_token') }}" data-copied="{{ __('Copied') }}">{{ __('Copy') }}</button></div>
@endif
<section class="card stack">
    <h2>{{ __('Connect Claude, ChatGPT or Gemini') }}</h2>
    <p class="small" style="margin:0">{{ __('Add a custom MCP connector in the AI app with this server URL and a token below as the Bearer token:') }}</p>
    <div class="row"><code style="padding:8px 12px;background:var(--input);border-radius:10px">{{ route('mcp') }}</code><button class="btn sm" data-copy="{{ route('mcp') }}" data-copied="{{ __('Copied') }}">{{ __('Copy') }}</button></div>
    <p class="xs muted" style="margin:0">{{ __('Tools: today summary, search leads, lead details, find properties, pipeline report; with write access also add lead, add note, add follow-up. Phone numbers are masked unless allowed. Connector support differs between AI apps and changes often.') }}</p>
</section>
<form method="POST" action="{{ route('admin.mcp.create') }}" class="card stack">@csrf
    <h2>{{ __('New token') }}</h2>
    <div class="form-grid">
        <x-field name="name" :label="__('Name')" :placeholder="__('e.g. Rahul – Claude')" required/>
        <x-field name="user_id" :label="__('Acts as user')" :options="$users->mapWithKeys(fn($u) => [$u->id => $u->name.' ('.__($u->role).')'])"/>
        <x-field name="days" type="number" :label="__('Expires after (days, empty = never)')" value="90"/>
        <x-check name="can_write" :label="__('Allow adding leads, notes and follow-ups')"/>
        <x-check name="can_see_contacts" :label="__('Show full phone numbers')"/>
    </div>
    <div class="form-actions"><button class="btn primary">{{ __('Create token') }}</button></div>
</form>
<section class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('User') }}</th><th>{{ __('Access') }}</th><th>{{ __('Last used') }}</th><th>{{ __('Expires') }}</th><th></th></tr></thead>
    <tbody>@forelse($tokens as $t)<tr><td><b>{{ $t->name }}</b><div class="xs muted">{{ $t->prefix }}…</div></td><td>{{ $t->user?->name }}</td><td>{{ $t->can_write ? __('Read & write') : __('Read only') }}{{ $t->can_see_contacts ? ' · '.__('phones') : '' }}</td><td class="muted">{{ $t->last_used_at?->diffForHumans() ?? '—' }}</td><td class="muted">{{ $t->revoked_at ? __('Revoked') : ($t->expires_at?->format('d M Y') ?? __('Never')) }}</td>
        <td>@unless($t->revoked_at)<form method="POST" action="{{ route('admin.mcp.revoke', $t) }}">@csrf<button class="btn sm" data-confirm="{{ __('Revoke this token?') }}">{{ __('Revoke') }}</button></form>@endunless</td></tr>@empty<tr><td colspan="6" class="empty">{{ __('No tokens yet.') }}</td></tr>@endforelse</tbody>
</table></div></section>

@elseif($tab === 'updates')
<section class="card stack">
    <div class="row between"><div><h2>{{ __('Version :v', ['v' => $version]) }}</h2><div class="xs muted">{{ __('Updates are signed. A backup is taken first and restored if anything fails.') }}</div></div>
        <form method="POST" action="{{ route('admin.backup') }}">@csrf<button class="btn"><x-icon name="download" :size="16"/>{{ __('Download backup now') }}</button></form></div>
    <form method="POST" action="{{ route('admin.updates.check') }}" class="form-grid">@csrf
        <x-field name="update_manifest_url" type="url" :label="__('Update server manifest URL')" :value="app(\App\Services\UpdateService::class)->manifestUrl()" class="wide"/>
        <x-field name="update_token" :label="__('Update licence token (optional)')" :value="$mask('update_token')"/>
        <div class="field"><span>&nbsp;</span><button class="btn">{{ __('Check for updates') }}</button></div>
    </form>
    @if($check)
        @if(! $check['ok'])<div class="alert bad">{{ __('Could not reach the update server:') }} {{ $check['error'] }}</div>
        @elseif($check['available'])
            <div class="alert info"><b>{{ __('Update available: v:v', ['v' => $check['manifest']['version']]) }}</b>@if(! empty($check['manifest']['changelog']))<div class="small" style="white-space:pre-line;margin-top:6px">{{ $check['manifest']['changelog'] }}</div>@endif</div>
            <form method="POST" action="{{ route('admin.updates.apply') }}">@csrf<button class="btn primary" data-confirm="{{ __('Back up and install the update now? The app will be in maintenance mode for a minute.') }}">{{ __('Back up and update') }}</button></form>
        @else<div class="alert ok">{{ __('You are on the latest version.') }}</div>@endif
    @endif
</section>
<section class="card flush"><div class="card-head"><h2>{{ __('Update history') }}</h2></div>
    @forelse($updates as $u)<div class="list-row"><div class="grow"><b>{{ $u->from_version }} → {{ $u->to_version }}</b><div class="xs muted" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($u->log, 300) }}</div></div><span class="chip {{ $u->status === 'success' ? 'ok' : 'bad' }}">{{ __($u->status) }}</span><span class="xs muted">{{ $u->created_at->format('d M Y H:i') }}</span></div>@empty<div class="empty">{{ __('No updates installed yet.') }}</div>@endforelse
</section>

@elseif($tab === 'audit')
<section class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Item') }}</th><th>IP</th></tr></thead>
    <tbody>@foreach($logs as $l)<tr><td class="nowrap muted">{{ $l->created_at->format('d M H:i') }}</td><td>{{ $l->user?->name ?? '—' }}</td><td>{{ $l->action }}</td><td class="small">{{ $l->subject_type }} {{ $l->subject_id }} {{ $l->meta ? json_encode($l->meta, JSON_UNESCAPED_UNICODE) : '' }}</td><td class="muted">{{ $l->ip }}</td></tr>@endforeach</tbody>
</table></div></section>
{{ $logs->links('partials.pagination') }}
@endif
@endsection
