@extends('layouts.app', ['view' => 'board'])
@php $view = 'board'; @endphp
@section('actions')
    <a href="#paste" data-open="paste-dlg" class="btn">{{ __('Paste enquiry') }}</a>
    <a href="{{ route('leads.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add lead') }}</a>
@endsection
@section('content')
@include('leads._head')
@include('leads._filters')
<div class="kanban" aria-label="{{ __('Lead pipeline') }}">
    @foreach($columns as $stage => $col)
        <section class="kcol" data-stage="{{ $stage }}" aria-label="{{ __($stage) }}">
            <div class="kcol-head"><span>{{ __($stage) }} <span class="chip grey" data-count>{{ $col['leads']->count() }}</span></span><span class="xs muted">{{ \App\Support\Money::short($col['value']) }}</span></div>
            <div class="kcol-body">
                @foreach($col['leads'] as $l)
                    <a class="kcard" href="{{ route('leads.show', $l) }}" @if(! auth()->user()->isPartner()) draggable="true" data-stage-url="{{ route('leads.stage', $l) }}" @endif>
                        <div class="row between" style="flex-wrap:nowrap"><b>{{ $l->name }}</b><x-stage-chip :lead="$l"/></div>
                        <div class="xs muted">{{ trim(__($l->property_type ?? '').' · '.($l->preferred_sectors ?: '').' · '.__($l->source), ' ·') }}</div>
                        <div class="row between xs" style="margin-top:6px"><b>{{ $l->budgetLabel() }}</b>@if($l->assignee)<span class="avatar sm" style="width:26px;height:26px;font-size:11px" title="{{ $l->assignee->name }}">{{ mb_substr($l->assignee->name, 0, 2) }}</span>@endif</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
<p class="xs muted">{{ __('Tip: on a laptop, drag a card to another column to change its stage. On a phone, open the lead to change it.') }}</p>
@endsection
