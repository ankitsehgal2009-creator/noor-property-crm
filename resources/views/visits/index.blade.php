@extends('layouts.app')
@section('actions')<a href="#add" data-open="visit-dlg" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Book visit') }}</a>@endsection
@section('content')
<div class="cols">
    <div class="col-main">
        <section class="card flush">
            <div class="card-head"><h2>{{ $day ? $day->translatedFormat('l, j F') : __('Upcoming visits') }}</h2>@if($day)<a href="{{ route('visits.index') }}" class="small">{{ __('Show upcoming') }}</a>@endif</div>
            @forelse($visits as $v)
                <div class="list-row">
                    <div style="min-width:86px"><b>{{ $v->scheduled_at->format('h:i A') }}</b><div class="xs muted">{{ $v->scheduled_at->format('d M') }}</div></div>
                    <div class="grow"><a class="title" href="{{ route('leads.show', $v->lead) }}">{{ $v->lead?->name }}</a><div class="small muted">{{ $v->property?->title ?? __('Property not chosen') }} · {{ $v->staff?->name }}</div></div>
                    <span class="chip {{ $v->status === 'done' ? 'ok' : ($v->status === 'scheduled' ? 'wait' : 'grey') }}">{{ __($v->status) }}</span>
                    @if($v->property && $v->property->lat)<a class="btn sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $v->property->lat }},{{ $v->property->lng }}">{{ __('Map') }}</a>@endif
                    @if($v->status === 'scheduled')
                        <form method="POST" action="{{ route('visits.update', $v) }}" class="row">@csrf @method('PUT')
                            <input type="hidden" name="status" value="done">
                            <input class="input" name="feedback" placeholder="{{ __('Feedback') }}" style="max-width:160px" aria-label="{{ __('Feedback') }}">
                            <button class="btn sm primary">{{ __('Done') }}</button>
                        </form>
                        <form method="POST" action="{{ route('visits.update', $v) }}">@csrf @method('PUT')<input type="hidden" name="status" value="cancelled"><button class="btn sm ghost">{{ __('Cancel') }}</button></form>
                    @elseif($v->feedback)<span class="small muted">{{ $v->feedback }}</span>@endif
                </div>
            @empty
                <div class="empty">{{ __('No visits.') }}</div>
            @endforelse
        </section>
    </div>
    <div class="col-side">
        <section class="dark-card">
            <div class="row between" style="margin-bottom:10px">
                <a class="icon-btn" style="background:transparent;color:inherit" href="?month={{ $month->copy()->subMonth()->format('Y-m') }}" aria-label="{{ __('Previous month') }}">‹</a>
                <h2>{{ $month->translatedFormat('F Y') }}</h2>
                <a class="icon-btn" style="background:transparent;color:inherit" href="?month={{ $month->copy()->addMonth()->format('Y-m') }}" aria-label="{{ __('Next month') }}">›</a>
            </div>
            <div class="calendar">
                @foreach(['Su','Mo','Tu','We','Th','Fr','Sa'] as $d)<div class="xs" style="font-weight:700;opacity:.8">{{ __($d) }}</div>@endforeach
                @for($i = 0; $i < $month->copy()->startOfMonth()->dayOfWeek; $i++)<div></div>@endfor
                @for($d = 1; $d <= $month->daysInMonth; $d++)
                    @php $date = $month->copy()->day($d); @endphp
                    <a href="?month={{ $month->format('Y-m') }}&day={{ $date->toDateString() }}" class="d {{ $date->isToday() ? 'today' : '' }} {{ isset($monthDays[$d]) ? 'has' : '' }}" title="{{ isset($monthDays[$d]) ? $monthDays[$d].' '.__('visits') : '' }}">{{ $d }}</a>
                @endfor
            </div>
            <p class="xs muted" style="margin:10px 0 0">{{ __('Green ring = visits booked. Tap a day to see them.') }}</p>
        </section>
    </div>
</div>
<dialog id="visit-dlg"><form class="dlg stack" method="POST" action="{{ route('visits.store') }}">@csrf
    <h2>{{ __('Book a site visit') }}</h2>
    <x-field name="lead_id" :label="__('Lead')" :options="$leads->pluck('name', 'id')" required/>
    <x-field name="property_id" :label="__('Property')" :options="$properties->mapWithKeys(fn($p) => [$p->id => $p->title.($p->sector ? ' · '.$p->sector : '')])" :empty="__('Choose later')"/>
    <x-field name="scheduled_at" type="datetime-local" :label="__('Date and time')" required/>
    @if(auth()->user()->isOwner())<x-field name="staff_id" :label="__('Staff')" :options="$staff->pluck('name', 'id')"/>@endif
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Book visit') }}</button></div>
</form></dialog>
@endsection
