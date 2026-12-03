@extends('layouts.app')
@section('actions')<a href="#add" data-open="task-dlg" class="btn primary"><x-icon name="plus" :size="18"/>{{ __('Add task') }}</a>@endsection
@section('content')
<nav class="tabs" aria-label="{{ __('Filter') }}">
    @foreach(['today' => __('Today').' ('.$counts['today'].')', 'overdue' => __('Overdue').' ('.$counts['overdue'].')', 'upcoming' => __('Upcoming').' ('.$counts['upcoming'].')', 'todo' => __('To-do list'), 'done' => __('Done')] as $k => $label)
        <a href="?tab={{ $k }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
<div class="card flush">
    @forelse($tasks as $t)
        <div class="list-row">
            <form method="POST" action="{{ route('tasks.done', $t) }}">@csrf<button class="icon-btn" aria-label="{{ $t->done_at ? __('Mark not done') : __('Mark done') }}" style="{{ $t->done_at ? 'background:#E3F1D6' : '' }}"><x-icon name="check" :size="18"/></button></form>
            <div class="grow">
                <div class="title" style="{{ $t->done_at ? 'text-decoration:line-through;opacity:.6' : '' }}">{{ $t->title }} @if($t->priority === 'high')<span class="chip hot">{{ __('High') }}</span>@endif <span class="chip grey">{{ __($t->kind) }}</span></div>
                <div class="small muted">@if($t->lead)<a href="{{ route('leads.show', $t->lead) }}">{{ $t->lead->name }}</a> · {{ $t->lead->phone }} · @endif{{ $t->assignee?->name }}</div>
            </div>
            <span class="small nowrap" style="{{ $t->isOverdue() ? 'color:#B42318;font-weight:700' : '' }}">{{ $t->due_at?->format('d M, h:i A') }}</span>
            @if($t->lead)
                <a class="icon-btn" href="tel:{{ $t->lead->phone }}" aria-label="{{ __('Call') }}"><x-icon name="phone" :size="18"/></a>
                <a class="btn wa sm" href="{{ \App\Services\WhatsAppService::link($t->lead->phone, __('Hello :name', ['name' => $t->lead->name])) }}" target="_blank" rel="noopener">WhatsApp</a>
            @endif
            <form method="POST" action="{{ route('tasks.destroy', $t) }}">@csrf @method('DELETE')<button class="icon-btn" aria-label="{{ __('Delete') }}" data-confirm="{{ __('Delete this task?') }}"><x-icon name="trash" :size="16"/></button></form>
        </div>
    @empty
        <div class="empty">{{ __('Nothing here.') }}</div>
    @endforelse
</div>
{{ $tasks->links('partials.pagination') }}
<dialog id="task-dlg"><form class="dlg stack" method="POST" action="{{ route('tasks.store') }}">@csrf
    <h2>{{ __('Add task') }}</h2>
    <x-field name="title" :label="__('What to do')" required/>
    <div class="grid g2">
        <x-field name="kind" :label="__('Type')" :options="['follow_up' => __('Follow-up'), 'todo' => __('To-do'), 'reminder' => __('Reminder')]"/>
        <x-field name="priority" :label="__('Priority')" value="normal" :options="['low' => __('Low'), 'normal' => __('Normal'), 'high' => __('High')]"/>
        <x-field name="due_at" type="datetime-local" :label="__('Due')"/>
        <x-field name="lead_id" :label="__('Lead')" :options="$leads->mapWithKeys(fn($l) => [$l->id => $l->name.' · '.$l->phone])" :empty="__('None')"/>
        @if(auth()->user()->isOwner())<x-field name="assigned_to" :label="__('Assign to')" :value="auth()->id()" :options="$staff->pluck('name', 'id')"/>@endif
    </div>
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Save') }}</button></div>
</form></dialog>
@endsection
