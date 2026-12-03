@extends('layouts.app')
@section('actions')<a href="{{ route('automations.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('New rule') }}</a>@endsection
@section('content')
<p class="muted small" style="margin:0">{{ __('Rules that run on their own. Staff still make every call; the app reminds, messages and assigns.') }}</p>
<section class="grid g4">
    <x-kpi :label="__('Active rules')" :value="$rules->where('active', true)->count()" :note="__(':n paused', ['n' => $rules->where('active', false)->count()])"/>
    <x-kpi :label="__('Runs this week')" :value="$week"/>
</section>
<div class="cols">
    <div class="col-main">
        @forelse($rules as $r)
            <div class="card row" style="align-items:flex-start;flex-wrap:nowrap">
                <span class="avatar" style="background:var(--accent-bright);color:#1E1B18;border-radius:12px"><x-icon name="automations" :size="18"/></span>
                <div style="flex:1;min-width:0">
                    <a href="{{ route('automations.edit', $r) }}" style="font-weight:700;text-decoration:none">{{ $r->name }}</a>
                    <div class="small muted"><b style="color:var(--ink)">{{ __('When') }}:</b> {{ __(\App\Models\AutomationRule::TRIGGERS[$r->trigger] ?? $r->trigger) }}@foreach($r->conditions ?? [] as $c), {{ $c['field'] }} {{ $c['op'] ?? 'is' }} {{ $c['value'] ?? '' }}@endforeach</div>
                    <div class="row" style="margin-top:6px">@foreach($r->actions ?? [] as $a)<span class="chip">{{ __(\App\Models\AutomationRule::ACTIONS[$a['type']] ?? $a['type']) }}</span>@endforeach</div>
                </div>
                <div style="text-align:right">
                    <form method="POST" action="{{ route('automations.toggle', $r) }}">@csrf<label class="switch" title="{{ __('On / off') }}"><input type="checkbox" @checked($r->active) onchange="this.form.submit()"><span></span></label></form>
                    <div class="xs muted nowrap">{{ __(':n runs', ['n' => $r->run_count]) }}</div>
                </div>
            </div>
        @empty
            <div class="card empty">{{ __('No rules yet.') }}</div>
        @endforelse
    </div>
    <div class="col-side">
        <section class="dark-card">
            <h2 style="margin-bottom:8px">{{ __('Recent runs') }}</h2>
            @forelse($runs as $run)<div class="row between small" style="padding:7px 0;border-top:1px solid rgba(255,255,255,.18);flex-wrap:nowrap"><span>{{ $run->summary }}</span><span class="muted nowrap">{{ $run->created_at->diffForHumans(null, true) }}</span></div>@empty<p class="small muted">{{ __('Nothing has run yet.') }}</p>@endforelse
        </section>
    </div>
</div>
@endsection
