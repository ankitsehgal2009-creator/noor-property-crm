@extends('layouts.app')
@section('actions')
    <a href="{{ route('leads.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add lead') }}</a>
@endsection
@section('content')
<section class="grid g4" aria-label="{{ __('Summary') }}">
    <x-kpi :label="__('Follow-ups due')" :value="$followCount" :note="$overdue ? __(':n overdue', ['n' => $overdue]) : __('All on time')" icon="bell"/>
    <x-kpi :label="__('New leads today')" :value="$newCount" :note="$newBySource->map(fn($n, $s) => $n.' '.__($s))->implode(', ') ?: __('None yet')" icon="plus" color="#D93C6A"/>
    <x-kpi :label="__('Site visits today')" :value="$visits->count()" :note="$visits->first() ? __('Next at :t', ['t' => $visits->first()->scheduled_at->format('h:i A')]) : __('No visits')" icon="visits" color="#5E9E2A"/>
    @if($pendingPayments !== null)
        <x-kpi :label="__('Payments due (7 days)')" :value="\App\Support\Money::short($pendingPayments)" :note="__(':n properties available', ['n' => $available])" icon="deals" color="#2F5FC4"/>
    @else
        <x-kpi :label="__('Available stock')" :value="$available" :note="__('properties')" icon="inventory" color="#2F5FC4"/>
    @endif
</section>

<div class="cols">
    <div class="col-main">
        <section class="card flush">
            <div class="card-head"><h2>{{ __('Follow-ups due today') }}</h2><a href="{{ route('tasks.index') }}" class="small" style="font-weight:600">{{ __('View all') }}</a></div>
            @forelse($tasksToday as $t)
                <div class="list-row">
                    <span class="avatar sm" style="background:var(--accent-soft);color:var(--accent-ink)">{{ mb_substr($t->lead?->name ?? $t->title, 0, 1) }}</span>
                    <div class="grow">
                        <div class="title">@if($t->lead)<a href="{{ route('leads.show', $t->lead) }}" class="title">{{ $t->lead->name }}</a> <x-stage-chip :lead="$t->lead"/>@else{{ $t->title }}@endif</div>
                        <div class="muted small">{{ $t->lead ? ($t->title.' · '.trim(($t->lead->property_type ? __($t->lead->property_type) : '').' '.$t->lead->preferred_sectors)) : $t->notes }}</div>
                    </div>
                    <span class="small {{ $t->isOverdue() ? '' : 'muted' }}" style="{{ $t->isOverdue() ? 'color:#B42318;font-weight:700' : '' }}">{{ $t->due_at?->format($t->due_at->isToday() ? 'h:i A' : 'd M') }}</span>
                    @if($t->lead)
                        <div class="row" style="gap:6px">
                            <a class="icon-btn" href="tel:{{ $t->lead->phone }}" aria-label="{{ __('Call') }}"><x-icon name="phone" :size="18"/></a>
                            <a class="btn wa sm" href="{{ \App\Services\WhatsAppService::link($t->lead->phone, __('Hello :name', ['name' => $t->lead->name])) }}" target="_blank" rel="noopener">WhatsApp</a>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('tasks.done', $t) }}">@csrf<button class="icon-btn" aria-label="{{ __('Mark done') }}"><x-icon name="check" :size="18"/></button></form>
                </div>
            @empty
                <div class="empty">{{ __('Nothing due. Great work!') }}</div>
            @endforelse
        </section>

        <section class="card flush">
            <div class="card-head"><h2>{{ __('New leads with matching properties') }}</h2><span class="xs muted">{{ __('Budget, sector and type matched automatically') }}</span></div>
            @forelse($matches as $m)
                <div class="list-row">
                    <div class="grow"><a class="title" href="{{ route('leads.show', $m['lead']) }}">{{ $m['lead']->name }}</a><div class="muted small">{{ trim(__($m['lead']->property_type ?? '').' · '.$m['lead']->budgetLabel()) }}</div></div>
                    <div class="row" style="flex:2 1 260px">
                        @foreach($m['props'] as $p)
                            <a href="{{ route('properties.show', $p) }}" class="chip grey" style="padding:6px 10px;border-radius:10px;text-decoration:none">{{ \Illuminate\Support\Str::limit($p->title, 28) }} · {{ \App\Support\Money::short($p->total_price) }}</a>
                        @endforeach
                    </div>
                    <a href="{{ route('leads.show', $m['lead']) }}#share" class="btn sm">{{ __('Send to client') }}</a>
                </div>
            @empty
                <div class="empty">{{ __('New leads from the last 7 days will show their matching properties here.') }}</div>
            @endforelse
        </section>

        @if(auth()->user()->isOwner())
        <section class="card">
            <div class="card-head"><h2>{{ __('Deal value, last 7 months') }}</h2></div>
            @php $max = max(1, $trend->max('value')); @endphp
            <div class="vbars" role="img" aria-label="{{ __('Deal value by month') }}">
                @foreach($trend as $m)<div class="b"><span style="height:{{ max(3, $m['value'] / $max * 100) }}%" title="{{ \App\Support\Money::short($m['value']) }}"></span>{{ $m['label'] }}</div>@endforeach
            </div>
        </section>
        @endif
    </div>

    <div class="col-side">
        <section class="dark-card">
            <div class="row between" style="margin-bottom:8px"><h2>{{ __('Site visits today') }}</h2><a href="{{ route('visits.index') }}" class="small" style="color:inherit">{{ __('All') }}</a></div>
            @forelse($visits as $v)
                <div class="row" style="padding:9px 0;border-top:1px solid rgba(255,255,255,.18);flex-wrap:nowrap">
                    <b style="min-width:72px">{{ $v->scheduled_at->format('h:i A') }}</b>
                    <div style="min-width:0"><div style="font-weight:700">{{ $v->lead?->name }}</div><div class="small muted">{{ $v->property?->title }} · {{ $v->staff?->name }}</div></div>
                </div>
            @empty
                <div class="small muted">{{ __('No visits booked for today.') }}</div>
            @endforelse
        </section>

        <section class="card">
            <div class="card-head"><h2>{{ __('Pipeline') }}</h2></div>
            @php $pmax = max(1, $pipeline->max() ?? 1); @endphp
            <div class="hbars">
                @foreach(['new', 'contacted', 'visit', 'negotiation'] as $s)
                    <div class="r"><span>{{ __($s) }}</span><div class="bar"><span style="width:{{ ($pipeline[$s] ?? 0) / $pmax * 100 }}%"></span></div><b class="num">{{ $pipeline[$s] ?? 0 }}</b></div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>{{ __('To-do') }}</h2></div>
            <form method="POST" action="{{ route('tasks.store') }}" class="row" style="flex-wrap:nowrap;margin-bottom:8px">@csrf
                <input type="hidden" name="kind" value="todo">
                <input class="input" name="title" placeholder="{{ __('Add a to-do…') }}" required aria-label="{{ __('New to-do') }}">
                <button class="icon-btn" aria-label="{{ __('Add') }}"><x-icon name="plus" :size="18"/></button>
            </form>
            @foreach($todos as $t)
                <form method="POST" action="{{ route('tasks.done', $t) }}" class="field check" style="min-height:34px">@csrf
                    <input type="checkbox" onchange="this.form.submit()" aria-label="{{ __('Done') }}"> <span>{{ $t->title }}</span>
                </form>
            @endforeach
        </section>

        <section class="card" data-price-calc>
            <div class="card-head"><h2>{{ __('Plot price calculator') }}</h2><a href="{{ route('calculators.index') }}" class="xs">{{ __('More calculators') }}</a></div>
            <div class="grid g2">
                <x-field name="rate" type="number" :label="__('Rate (₹ per unit)')" step="any" inputmode="decimal"/>
                <x-field name="area" type="number" :label="__('Area')" step="any" inputmode="decimal"/>
                <x-field name="plc_pct" type="number" :label="__('PLC / corner (%)')" step="any" inputmode="decimal"/>
                <x-field name="extra_charges" type="number" :label="__('Other charges (₹)')" step="any" inputmode="decimal"/>
            </div>
            <div class="row between" style="margin-top:12px;background:var(--input);border-radius:12px;padding:12px"><span class="muted">{{ __('Total') }}</span><strong style="font-size:18px" data-price-out>—</strong></div>
        </section>
    </div>
</div>
@endsection
