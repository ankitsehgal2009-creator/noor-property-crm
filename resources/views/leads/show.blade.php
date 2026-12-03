@extends('layouts.app')
@section('actions')
    <a href="tel:{{ $lead->phone }}" class="btn"><x-icon name="phone" :size="18"/>{{ __('Call') }}</a>
    <a href="{{ \App\Services\WhatsAppService::link($lead->phone, __('Hello :name', ['name' => $lead->name])) }}" class="btn wa" target="_blank" rel="noopener">WhatsApp</a>
    <a href="{{ route('leads.edit', $lead) }}" class="btn"><x-icon name="edit" :size="18"/>{{ __('Edit') }}</a>
@endsection
@section('content')
@if(session('share_url'))
    <div class="alert info row between">
        <span>{{ __('Client link:') }} <a href="{{ session('share_url') }}" target="_blank">{{ session('share_url') }}</a></span>
        <span class="row"><button class="btn sm" data-copy="{{ session('share_url') }}" data-copied="{{ __('Copied') }}">{{ __('Copy') }}</button><a class="btn wa sm" href="{{ session('share_wa') }}" target="_blank" rel="noopener">{{ __('Send on WhatsApp') }}</a></span>
    </div>
@endif

<div class="cols">
    <div class="col-main">
        <section class="card">
            <div class="row between" style="margin-bottom:10px">
                <div class="row"><x-stage-chip :lead="$lead"/><span class="chip grey">{{ __($lead->stage) }}</span>@if($lead->whatsapp_opt_in)<span class="chip ok">{{ __('WhatsApp opt-in') }}</span>@endif</div>
                @unless(auth()->user()->isPartner())
                <form method="POST" action="{{ route('leads.stage', $lead) }}" class="row">@csrf
                    <select name="stage" class="input" style="max-width:180px" data-autosubmit aria-label="{{ __('Change stage') }}">@foreach(\App\Models\Lead::STAGES as $s)<option value="{{ $s }}" @selected($lead->stage === $s)>{{ __($s) }}</option>@endforeach</select>
                </form>
                @endunless
            </div>
            <div class="grid g3">
                <div><div class="xs muted">{{ __('Phone') }}</div><b><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a></b></div>
                <div><div class="xs muted">{{ __('Wants') }}</div><b>{{ __(ucfirst($lead->purpose)) }} · {{ $lead->property_type ? __($lead->property_type) : __('Any') }}</b></div>
                <div><div class="xs muted">{{ __('Budget') }}</div><b>{{ $lead->budgetLabel() }}</b></div>
                <div><div class="xs muted">{{ __('Areas') }}</div><b>{{ $lead->preferred_sectors ?: '—' }}</b></div>
                <div><div class="xs muted">{{ __('Size') }}</div><b>{{ $lead->area_min || $lead->area_max ? trim(($lead->area_min ?: '').' – '.($lead->area_max ?: '').' '.\App\Support\Area::label($lead->area_unit), ' –') : '—' }}</b></div>
                <div><div class="xs muted">{{ __('Staff') }}</div><b>{{ $lead->assignee?->name ?? '—' }}</b>@if($lead->partner)<div class="xs muted">{{ __('Partner') }}: {{ $lead->partner->company ?: $lead->partner->name }}</div>@endif</div>
            </div>
            @if($lead->notes)<p class="small" style="margin:12px 0 0;white-space:pre-line">{{ $lead->notes }}</p>@endif
            @if($lead->property)<p class="small" style="margin:8px 0 0">{{ __('Enquired about') }}: <a href="{{ route('properties.show', $lead->property) }}">{{ $lead->property->title }}</a></p>@endif
        </section>

        <section class="card">
            <h2 style="margin-bottom:10px">{{ __('Log a call or note') }}</h2>
            <form method="POST" action="{{ route('leads.activity', $lead) }}" class="stack">@csrf
                <div class="form-grid">
                    <x-field name="type" :label="__('Type')" value="call" :options="['call' => __('Call'), 'whatsapp' => __('WhatsApp'), 'note' => __('Note'), 'visit' => __('Meeting / visit'), 'email' => __('Email')]"/>
                    <x-field name="outcome" :label="__('Result')" :options="['connected' => __('Talked'), 'no_answer' => __('No answer'), 'busy' => __('Busy / call back'), 'interested' => __('Interested'), 'not_interested' => __('Not interested')]" :empty="'—'"/>
                    <x-field name="temperature" :label="__('Mark as')" :options="['hot' => __('Hot'), 'warm' => __('Warm'), 'cold' => __('Cold')]" :empty="__('No change')"/>
                    <x-field name="next_follow_up" type="date" :label="__('Next follow-up')"/>
                    <x-field name="body" type="textarea" :label="__('What happened?')" class="wide" rows="2"/>
                </div>
                <div class="form-actions"><button class="btn primary">{{ __('Save') }}</button></div>
            </form>
        </section>

        @unless(auth()->user()->isPartner())
        <section class="card" id="share">
            <div class="card-head"><h2>{{ __('Matching properties') }}</h2><span class="xs muted">{{ __('Tick and send a private link') }}</span></div>
            @if($matches->isEmpty())
                <div class="empty">{{ __('No available property matches yet. Widen the budget or areas, or add stock.') }}</div>
            @else
                <form method="POST" action="{{ route('leads.share', $lead) }}">@csrf
                    <div class="prop-grid">
                        @foreach($matches as $p)
                            <label class="prop-card" style="cursor:pointer">
                                <div class="ph">@if($p->images->first())<img src="{{ $p->images->first()->thumbUrl() }}" alt="{{ $p->images->first()->alt }}" loading="lazy">@endif<span class="chip">{{ $p->code }}</span></div>
                                <div class="body">
                                    <div class="row between" style="flex-wrap:nowrap"><b>{{ \Illuminate\Support\Str::limit($p->title, 40) }}</b><input type="checkbox" name="property_ids[]" value="{{ $p->id }}" style="width:22px;height:22px;accent-color:var(--accent)" aria-label="{{ __('Select') }}"></div>
                                    <span class="small muted">{{ $p->sector }} · {{ $p->areaLabel() }}</span>
                                    <span class="price">{{ \App\Support\Money::short($p->total_price) }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <div class="form-actions"><button class="btn primary"><x-icon name="share" :size="18"/>{{ __('Create client link') }}</button></div>
                </form>
            @endif
            @foreach($shares as $s)
                <div class="row between small" style="border-top:1px solid var(--border);padding-top:8px;margin-top:8px"><a href="{{ $s->url() }}" target="_blank">{{ $s->url() }}</a><span class="muted">{{ trans_choice(':n view|:n views', $s->views, ['n' => $s->views]) }}{{ $s->last_viewed_at ? ' · '.$s->last_viewed_at->diffForHumans() : '' }}</span></div>
            @endforeach
        </section>
        @endunless

        <section class="card">
            <h2 style="margin-bottom:12px">{{ __('History') }}</h2>
            <ul class="timeline">
                @forelse($lead->activities as $a)
                    <li><div class="small"><b>{{ __(ucfirst($a->type)) }}</b>@if($a->outcome) · {{ __($a->outcome) }}@endif <span class="muted">· {{ $a->created_at->format('d M, h:i A') }}{{ $a->user ? ' · '.$a->user->name : '' }}</span></div>@if($a->body)<div class="small" style="white-space:pre-line">{{ $a->body }}</div>@endif</li>
                @empty
                    <li class="muted small">{{ __('No history yet.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="col-side">
        <section class="card">
            <h2 style="margin-bottom:10px">{{ __('WhatsApp templates') }}</h2>
            @forelse($templates as $t)
                <a class="btn block sm" style="justify-content:flex-start;margin-bottom:8px" target="_blank" rel="noopener" href="{{ \App\Services\WhatsAppService::link($lead->phone, $t->render($vars)) }}">{{ \Illuminate\Support\Str::headline($t->name) }} <span class="chip grey" style="margin-left:auto">{{ strtoupper($t->language) }}</span></a>
            @empty
                <p class="small muted">{{ __('Add templates in Settings → Message templates.') }}</p>
            @endforelse
            @if(\App\Support\Feature::on('ai'))
                <div class="stack" style="margin-top:8px" id="ai-suggest">
                    <div class="row"><button type="button" class="btn sm" data-lang="hinglish">{{ __('AI follow-up (Hinglish)') }}</button><button type="button" class="btn sm" data-lang="Hindi">हिन्दी</button><button type="button" class="btn sm" data-lang="English">English</button></div>
                    <textarea class="input" rows="4" hidden aria-label="{{ __('Suggested message') }}"></textarea>
                    <a class="btn wa sm" hidden target="_blank" rel="noopener">{{ __('Send this on WhatsApp') }}</a>
                </div>
            @endif
        </section>

        @unless(auth()->user()->isPartner())
        <section class="card">
            <h2 style="margin-bottom:10px">{{ __('Book a site visit') }}</h2>
            <form method="POST" action="{{ route('visits.store') }}" class="stack">@csrf
                <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                <x-field name="property_id" :label="__('Property')" :options="$matches->pluck('title', 'id')->union($lead->property ? [$lead->property->id => $lead->property->title] : [])" :empty="__('Choose later')"/>
                <x-field name="scheduled_at" type="datetime-local" :label="__('Date and time')" required/>
                @if(auth()->user()->isOwner())<x-field name="staff_id" :label="__('Staff')" :value="$lead->assigned_to" :options="$staff->pluck('name', 'id')"/>@endif
                <button class="btn primary">{{ __('Book visit') }}</button>
            </form>
            @foreach($lead->visits as $v)
                <div class="row between small" style="border-top:1px solid var(--border);padding-top:8px;margin-top:8px"><span>{{ $v->scheduled_at->format('d M, h:i A') }} · {{ $v->property?->title }}</span><span class="chip {{ $v->status === 'done' ? 'ok' : 'grey' }}">{{ __($v->status) }}</span></div>
            @endforeach
        </section>

        <section class="card">
            <h2 style="margin-bottom:10px">{{ __('Follow-ups') }}</h2>
            @foreach($lead->tasks->take(6) as $t)
                <form method="POST" action="{{ route('tasks.done', $t) }}" class="field check" style="min-height:34px">@csrf
                    <input type="checkbox" onchange="this.form.submit()" @checked($t->done_at)> <span style="{{ $t->done_at ? 'text-decoration:line-through;opacity:.6' : '' }}">{{ $t->title }} <span class="muted xs">{{ $t->due_at?->format('d M') }}</span></span>
                </form>
            @endforeach
        </section>
        @endunless

        @if(! auth()->user()->isPartner() && $lead->stage !== 'won')
            <a href="{{ route('deals.create', ['lead' => $lead->id]) }}" class="btn primary block">{{ __('Mark as booked / create deal') }}</a>
        @endif
        @if(auth()->user()->isOwner())
            <form method="POST" action="{{ route('leads.destroy', $lead) }}">@csrf @method('DELETE')<button class="btn ghost block" data-confirm="{{ __('Delete this lead permanently?') }}">{{ __('Delete lead') }}</button></form>
        @endif
    </div>
</div>
@push('scripts')
<script>
document.querySelectorAll('#ai-suggest [data-lang]').forEach(b => b.addEventListener('click', async () => {
    const box = document.querySelector('#ai-suggest textarea'), send = document.querySelector('#ai-suggest a');
    box.hidden = false; box.value = '…';
    const r = await fetch(@json(route('leads.suggest', $lead)) + '?lang=' + encodeURIComponent(b.dataset.lang), {headers: {Accept: 'application/json'}}).then(r => r.json()).catch(() => ({ok:false,error:'Network error'}));
    box.value = r.ok ? r.text : r.error;
    if (r.ok) { send.hidden = false; send.href = @json(\App\Services\WhatsAppService::link($lead->phone)) + '?text=' + encodeURIComponent(r.text); }
}));
</script>
@endpush
@endsection
