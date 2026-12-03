@extends('layouts.app')
@section('actions')
    @if($deal->client_phone)<a class="btn wa" target="_blank" rel="noopener" href="{{ \App\Services\WhatsAppService::link($deal->client_phone, __('Hello :name', ['name' => $deal->client_name])) }}">WhatsApp</a>@endif
    <a href="{{ route('deals.edit', $deal) }}" class="btn"><x-icon name="edit" :size="16"/>{{ __('Edit') }}</a>
    <button class="btn" onclick="window.print()">{{ __('Print') }}</button>
@endsection
@section('content')
@php $stages = ['token', 'agreement', 'payments', 'registry', 'handover']; $idx = array_search($deal->stage, $stages); @endphp
<section class="card">
    <ol class="steps" aria-label="{{ __('Deal stages') }}">
        @foreach($stages as $i => $s)<li class="{{ $idx !== false && $i < $idx ? 'done' : ($i === $idx ? 'now' : '') }} {{ $deal->stage === 'closed' ? 'done' : '' }}"><i></i><b>{{ __($s) }}</b></li>@endforeach
    </ol>
</section>
<section class="grid g4">
    <x-kpi :label="__('Deal value')" :value="\App\Support\Money::short($deal->deal_value)"/>
    <x-kpi :label="__('Our commission')" :value="\App\Support\Money::short($deal->commission_amount)" :note="__('Received :a', ['a' => \App\Support\Money::short($deal->commission_received)])"/>
    <x-kpi :label="__('Client paid')" :value="\App\Support\Money::short($deal->paidTotal())"/>
    <x-kpi :label="__('Client still owes')" :value="\App\Support\Money::short($deal->dueTotal())"/>
</section>
<div class="cols">
    <div class="col-main">
        <section>
            <div class="row between" style="margin-bottom:12px"><h2>{{ __('Documents') }} · {{ $deal->documents->whereIn('status', ['received', 'verified', 'approved', 'sent'])->count() }}/{{ $deal->documents->count() }}</h2><span class="xs muted">{{ __('Files are private. Only logged-in staff can download.') }}</span></div>
            <div class="grid g2">
                @foreach($deal->documents as $doc)
                    @php $cls = in_array($doc->status, ['received', 'verified', 'approved', 'sent']) ? 'ok' : ($doc->status === 'needs_approval' ? 'hot' : ($doc->status === 'changes_requested' ? 'bad' : ($doc->status === 'not_started' ? 'grey' : 'wait'))); @endphp
                    <div class="card" style="padding:12px 14px">
                        <div class="row between" style="flex-wrap:nowrap;gap:10px">
                            <div style="min-width:0"><b>{{ $doc->name }}</b><div class="xs muted">{{ __($doc->type) }}{{ $doc->version > 1 ? ' · v'.$doc->version : '' }}{{ $doc->uploader ? ' · '.$doc->uploader->name : '' }}</div></div>
                            <span class="chip {{ $cls }}">{{ __(str_replace('_', ' ', $doc->status)) }}</span>
                        </div>
                        @if($doc->note)<div class="xs muted" style="margin-top:6px">{{ $doc->note }}</div>@endif
                        <div class="row" style="margin-top:10px">
                            @if($doc->path)<a href="{{ route('documents.download', $doc) }}" class="btn sm"><x-icon name="download" :size="14"/>{{ __('Open') }}</a>@endif
                            <a href="#doc{{ $doc->id }}" data-open="doc{{ $doc->id }}" class="btn sm"><x-icon name="upload" :size="14"/>{{ $doc->path ? __('New version') : __('Upload') }}</a>
                            @if($doc->status === 'needs_approval' && auth()->user()->isOwner())
                                <form method="POST" action="{{ route('documents.review', $doc) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="btn sm primary">{{ __('Approve') }}</button></form>
                                <form method="POST" action="{{ route('documents.review', $doc) }}" class="row">@csrf<input type="hidden" name="decision" value="changes_requested"><input class="input" name="note" placeholder="{{ __('What to change') }}" style="max-width:150px;min-height:36px" aria-label="{{ __('Note') }}"><button class="btn sm">{{ __('Request changes') }}</button></form>
                            @elseif(in_array($doc->status, ['received']))
                                <form method="POST" action="{{ route('documents.review', $doc) }}">@csrf<input type="hidden" name="decision" value="verified"><button class="btn sm">{{ __('Mark verified') }}</button></form>
                            @endif
                        </div>
                    </div>
                    <dialog id="doc{{ $doc->id }}"><form class="dlg stack" method="POST" action="{{ route('deals.documents', $deal) }}" enctype="multipart/form-data">@csrf
                        <h2>{{ $doc->name }}</h2>
                        <input type="hidden" name="document_id" value="{{ $doc->id }}"><input type="hidden" name="type" value="{{ $doc->type }}"><input type="hidden" name="name" value="{{ $doc->name }}">
                        <input type="file" name="file" class="input" accept=".pdf,image/*,.doc,.docx">
                        <x-check name="needs_approval" :label="__('Send to owner for approval')"/>
                        <x-field name="status" :label="__('Or just set status')" :value="$doc->status" :options="collect(\App\Models\Document::STATUSES)->mapWithKeys(fn($s) => [$s => __(str_replace('_', ' ', $s))])"/>
                        <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Save') }}</button></div>
                    </form></dialog>
                @endforeach
            </div>
            <details style="margin-top:12px"><summary class="btn sm">{{ __('+ Add another document') }}</summary>
                <form class="card stack" style="margin-top:10px" method="POST" action="{{ route('deals.documents', $deal) }}" enctype="multipart/form-data">@csrf
                    <div class="form-grid"><x-field name="name" :label="__('Name')" required/><x-field name="type" :label="__('Type')" :options="collect(\App\Models\Document::TYPES)->mapWithKeys(fn($s) => [$s => __($s)])"/></div>
                    <input type="file" name="file" class="input"><x-check name="needs_approval" :label="__('Send to owner for approval')"/>
                    <div class="form-actions"><button class="btn primary">{{ __('Add') }}</button></div>
                </form>
            </details>
        </section>
    </div>
    <div class="col-side">
        <section class="dark-card">
            <h2 style="margin-bottom:8px">{{ __('Payment schedule') }}</h2>
            @forelse($deal->payments as $pay)
                <div class="row between" style="padding:9px 0;border-top:1px solid rgba(255,255,255,.2);flex-wrap:nowrap">
                    <div style="min-width:0"><b>{{ $pay->label }}</b><div class="xs muted">{{ $pay->paid_date ? __('Paid :d', ['d' => $pay->paid_date->format('d M')]).($pay->mode ? ' · '.__($pay->mode) : '') : ($pay->due_date ? __('Due :d', ['d' => $pay->due_date->format('d M')]) : '') }}</div></div>
                    <div style="text-align:right"><b>{{ \App\Support\Money::inr($pay->amount) }}</b>
                        <form method="POST" action="{{ route('payments.paid', $pay) }}">@csrf<button class="chip {{ $pay->paid_date ? 'ok' : 'wait' }}" style="border:0;cursor:pointer">{{ $pay->paid_date ? __('Paid') : __('Mark paid') }}</button></form>
                    </div>
                </div>
            @empty
                <p class="small muted">{{ __('No payments added.') }}</p>
            @endforelse
            <details style="margin-top:10px"><summary class="btn sm" style="background:rgba(255,255,255,.15);color:inherit;border-color:rgba(255,255,255,.3)">{{ __('+ Add payment') }}</summary>
                <form method="POST" action="{{ route('deals.payments', $deal) }}" class="stack" style="margin-top:10px;color:var(--ink)">@csrf
                    <input class="input" name="label" placeholder="{{ __('e.g. 40% second installment') }}" required aria-label="{{ __('Label') }}">
                    <input class="input" type="number" step="any" name="amount" placeholder="{{ __('Amount ₹') }}" required aria-label="{{ __('Amount') }}">
                    <label class="small" style="color:#fff">{{ __('Due date') }}<input class="input" type="date" name="due_date"></label>
                    <label class="small" style="color:#fff">{{ __('Paid on (if already paid)') }}<input class="input" type="date" name="paid_date"></label>
                    <select class="input" name="mode" aria-label="{{ __('Mode') }}"><option value="">{{ __('Mode') }}</option>@foreach(['cash','cheque','upi','bank','loan'] as $m)<option value="{{ $m }}">{{ __($m) }}</option>@endforeach</select>
                    <button class="btn primary">{{ __('Add') }}</button>
                </form>
            </details>
        </section>
        <section class="card small stack">
            <div><span class="muted">{{ __('Property') }}:</span> @if($deal->property)<a href="{{ route('properties.show', $deal->property) }}">{{ $deal->property->title }}</a>@else — @endif</div>
            <div><span class="muted">{{ __('Lead') }}:</span> @if($deal->lead)<a href="{{ route('leads.show', $deal->lead) }}">{{ $deal->lead->name }}</a>@else — @endif</div>
            <div><span class="muted">{{ __('Staff') }}:</span> {{ $deal->staff?->name ?? '—' }} {{ $deal->staff_share_pct ? '('.$deal->staff_share_pct.'%)' : '' }}</div>
            <div><span class="muted">{{ __('Partner') }}:</span> {{ $deal->partner ? ($deal->partner->company ?: $deal->partner->name).' · '.\App\Support\Money::inr($deal->partnerPayable()).($deal->partner_paid ? ' ✓' : '') : '—' }}</div>
            @if($deal->notes)<div style="white-space:pre-line">{{ $deal->notes }}</div>@endif
        </section>
    </div>
</div>
@endsection
