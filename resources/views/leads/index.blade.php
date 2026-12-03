@extends('layouts.app')
@php $view = 'list'; @endphp
@section('actions')
    <a href="#paste" data-open="paste-dlg" class="btn">{{ __('Paste enquiry') }}</a>
    <a href="{{ route('leads.create') }}" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add lead') }}</a>
@endsection
@section('content')
@include('leads._head')
@include('leads._filters')
<div class="card flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Wants') }}</th><th>{{ __('Budget') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Source') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Added') }}</th></tr></thead>
            <tbody>
            @forelse($leads as $l)
                <tr>
                    <td><a href="{{ route('leads.show', $l) }}" style="font-weight:700;text-decoration:none">{{ $l->name }}</a> <x-stage-chip :lead="$l"/></td>
                    <td class="nowrap"><a href="tel:{{ $l->phone }}">{{ $l->phone }}</a></td>
                    <td>{{ trim(__($l->property_type ?? '').' '.$l->preferred_sectors) ?: '—' }}</td>
                    <td class="nowrap">{{ $l->budgetLabel() }}</td>
                    <td>{{ __($l->stage) }}</td>
                    <td>{{ __($l->source) }}</td>
                    <td>{{ $l->assignee?->name ?? ($l->partner ? $l->partner->company ?? $l->partner->name : '—') }}</td>
                    <td class="nowrap muted">{{ $l->created_at->format('d M') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">{{ __('No leads found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $leads->links('partials.pagination') }}
@endsection
