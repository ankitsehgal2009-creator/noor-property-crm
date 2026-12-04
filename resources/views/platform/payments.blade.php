@extends('layouts.app')
@section('actions')<a class="btn" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"><x-icon name="download" :size="18"/>{{ __('Export CSV') }}</a>@endsection
@section('content')
<form class="row" method="GET">
    <select class="input" style="max-width:150px" name="status" aria-label="{{ __('Status') }}"><option value="">{{ __('Paid & failed') }}</option>@foreach(['paid' => __('Paid'), 'failed' => __('Failed'), 'created' => __('Started, not paid')] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <select class="input" style="max-width:150px" name="method" aria-label="{{ __('Method') }}"><option value="">{{ __('All methods') }}</option>@foreach(['razorpay' => 'Razorpay', 'upi' => 'UPI', 'bank' => __('Bank'), 'cash' => __('Cash'), 'cheque' => __('Cheque'), 'free' => __('Free')] as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
    <input class="input" type="date" name="from" value="{{ request('from') }}" style="max-width:160px" aria-label="{{ __('From') }}">
    <input class="input" type="date" name="to" value="{{ request('to') }}" style="max-width:160px" aria-label="{{ __('To') }}">
    <button class="btn sm">{{ __('Filter') }}</button>
    <span class="small muted" style="margin-left:auto">{{ __('Paid total: :t', ['t' => \App\Support\Money::inr($total)]) }}</span>
</form>
<div class="card flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Broker') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('GST') }}</th><th>{{ __('Total') }}</th><th>{{ __('Method') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($payments as $p)
        <tr><td>{{ $p->invoice_no ?? '—' }}</td><td>{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td>
            <td>@if($p->tenant)<a href="{{ route('platform.tenants.show', $p->tenant) }}">{{ $p->tenant->name }}</a>@endif</td>
            <td>{{ $p->plan?->name }} <span class="xs muted">{{ __(ucfirst($p->cycle)) }}</span></td>
            <td>{{ \App\Support\Money::inr($p->amount) }}</td><td>{{ \App\Support\Money::inr($p->tax) }}</td><td><b>{{ \App\Support\Money::inr($p->total) }}</b></td>
            <td>{{ strtoupper($p->method) }}<div class="xs muted">{{ $p->reference ?: $p->razorpay_payment_id }}</div></td>
            <td><span class="chip {{ $p->status === 'paid' ? 'ok' : ($p->status === 'failed' ? 'bad' : 'wait') }}">{{ __(ucfirst($p->status)) }}</span></td>
            <td>@if($p->status === 'paid')<a class="btn sm ghost" href="{{ route('billing.invoice', $p) }}" target="_blank">{{ __('Invoice') }}</a>@endif</td></tr>
    @empty<tr><td colspan="10" class="empty">{{ __('No payments yet.') }}</td></tr>@endforelse
    </tbody></table></div></div>
{{ $payments->links('partials.pagination') }}
@endsection
