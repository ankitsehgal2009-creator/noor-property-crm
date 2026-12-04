@extends('layouts.app')
@section('actions')
<form method="POST" action="{{ route('platform.tenants.open', $tenant) }}">@csrf<button class="btn primary"><x-icon name="external" :size="18"/>{{ __('Open their CRM') }}</button></form>
@endsection
@section('content')
<section class="grid g4">
    <div class="card kpi"><span class="label">{{ __('Status') }}</span><div class="value" style="font-size:1.2rem">@include('platform._state', ['t' => $tenant])</div><span class="note">{{ $tenant->accessEndsAt() ? __('till :d', ['d' => $tenant->accessEndsAt()->format('d M Y')]) : __('No end date') }}</span></div>
    <x-kpi :label="__('Plan')" :value="$tenant->plan?->name ?? '—'" :note="\App\Support\Money::inr($tenant->price()).' / '.__($tenant->billing_cycle === 'yearly' ? 'year' : 'month')"/>
    <x-kpi :label="__('Leads · properties')" :value="$stats['leads'].' · '.$stats['properties']"/>
    <x-kpi :label="__('Last login')" :value="$stats['last_login'] ? \Carbon\Carbon::parse($stats['last_login'])->diffForHumans() : __('Never')"/>
</section>

<section class="grid g2">
<form method="POST" action="{{ route('platform.tenants.update', $tenant) }}" class="card stack">@csrf @method('PUT')
    <h2>{{ __('Account & subscription') }}</h2>
    <div class="form-grid">
        <x-field name="name" :label="__('Business name')" :value="$tenant->name" required/>
        <x-field name="slug" :label="__('Short id (used in webhook links)')" :value="$tenant->slug" required/>
        <x-field name="owner_name" :label="__('Owner name')" :value="$tenant->owner_name"/>
        <x-field name="email" type="email" :label="__('Billing email')" :value="$tenant->email"/>
        <x-field name="phone" :label="__('Phone')" :value="$tenant->phone"/>
        <x-field name="city" :label="__('City')" :value="$tenant->city"/>
        <x-field name="gstin" :label="__('GSTIN (for invoices)')" :value="$tenant->gstin"/>
        <x-field name="domain" :label="__('Custom domain')" :value="$tenant->domain" placeholder="crm.brokername.in"/>
        <x-field name="plan_id" :label="__('Plan')" :options="$plans->pluck('name', 'id')->all()" :value="$tenant->plan_id" required/>
        <x-field name="billing_cycle" :label="__('Billing')" :options="['monthly' => __('Monthly'), 'yearly' => __('Yearly')]" :value="$tenant->billing_cycle"/>
        <x-field name="custom_price" type="number" step="0.01" :label="__('Special price (blank = plan price)')" :value="$tenant->custom_price"/>
        <x-field name="status" :label="__('Account')" :options="['active' => __('Active'), 'suspended' => __('Paused (nobody can log in)')]" :value="$tenant->status"/>
        <x-field name="trial_ends_at" type="date" :label="__('Trial ends')" :value="$tenant->trial_ends_at?->toDateString()"/>
        <x-field name="subscription_ends_at" type="date" :label="__('Paid till')" :value="$tenant->subscription_ends_at?->toDateString()"/>
        <x-field name="notes" type="textarea" :label="__('Private notes')" :value="$tenant->notes" class="span2"/>
    </div>
    <button class="btn primary">{{ __('Save') }}</button>
</form>

<div class="stack">
    <div class="card stack">
        <h2>{{ __('Usage vs plan') }}</h2>
        @foreach(\App\Models\Plan::LIMITS as $k => $label)
            @php $max = $tenant->limit($k); $used = $usage[$k] ?? 0; $pct = $max ? min(100, round($used * 100 / max(1, $max))) : 0; @endphp
            <div><div class="row between small"><span>{{ __($label) }}</span><b>{{ number_format($used) }}{{ $max ? ' / '.number_format($max) : ' · '.__('no limit') }}</b></div>
                <div class="meter"><i style="width:{{ $pct }}%;{{ $pct >= 90 ? 'background:#c2410c' : '' }}"></i></div></div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('platform.tenants.extend', $tenant) }}" class="card stack">@csrf
        <h2>{{ __('Quick extend') }}</h2>
        <div class="row">
            <select class="input" name="what" style="max-width:170px" aria-label="{{ __('What') }}"><option value="subscription">{{ __('Paid period') }}</option><option value="trial">{{ __('Free trial') }}</option></select>
            <select class="input" name="days" style="max-width:130px" aria-label="{{ __('Days') }}">@foreach([7, 15, 30, 90, 365] as $d)<option value="{{ $d }}">{{ $d }} {{ __('days') }}</option>@endforeach</select>
            <button class="btn">{{ __('Extend') }}</button>
        </div>
        <p class="xs muted" style="margin:0">{{ __('For goodwill or a delayed payment. To record money received, use “Record payment”.') }}</p>
    </form>
    <form method="POST" action="{{ route('platform.tenants.payment', $tenant) }}" class="card stack">@csrf
        <h2>{{ __('Record payment') }}</h2>
        <div class="form-grid">
            <x-field name="plan_id" :label="__('Plan')" :options="$plans->pluck('name', 'id')->all()" :value="$tenant->plan_id"/>
            <x-field name="cycle" :label="__('Period')" :options="['monthly' => __('1 month'), 'yearly' => __('1 year')]" :value="$tenant->billing_cycle"/>
            <x-field name="amount" type="number" step="0.01" :label="__('Amount before GST')" :value="$tenant->price()" required/>
            <x-field name="tax" type="number" step="0.01" :label="__('GST (blank = :p%)', ['p' => $billing->taxPct()])"/>
            <x-field name="method" :label="__('Paid by')" :options="['upi' => 'UPI', 'bank' => __('Bank transfer'), 'cash' => __('Cash'), 'cheque' => __('Cheque'), 'razorpay' => 'Razorpay', 'free' => __('Free / complimentary')]"/>
            <x-field name="reference" :label="__('Reference / UTR')"/>
        </div>
        <button class="btn primary">{{ __('Save payment and extend') }}</button>
    </form>
</div>
</section>

<section class="card flush"><div class="card-head"><h2>{{ __('Logins') }}</h2>
    <form method="POST" action="{{ route('platform.tenants.reset', $tenant) }}">@csrf<button class="btn sm" data-confirm="{{ __('Make a new password for the owner?') }}">{{ __('Reset owner password') }}</button></form></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
    @foreach($users as $u)<tr><td><b>{{ $u->name }}</b></td><td>{{ $u->email }}</td><td>{{ __(ucfirst($u->role)) }}</td><td>{{ $u->last_login_at?->diffForHumans() ?? __('Never') }}</td><td><span class="chip {{ $u->active ? 'ok' : 'grey' }}">{{ $u->active ? __('Active') : __('Off') }}</span></td></tr>@endforeach
    </tbody></table></div>
</section>

<section class="card flush"><div class="card-head"><h2>{{ __('Payments') }}</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Period') }}</th><th>{{ __('Total') }}</th><th>{{ __('Method') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
    @forelse($payments as $p)<tr><td>{{ $p->invoice_no ?? '—' }}</td><td>{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</td><td>{{ $p->plan?->name }}</td>
        <td class="small">{{ $p->period_start?->format('d M y') }} – {{ $p->period_end?->format('d M y') }}</td><td><b>{{ \App\Support\Money::inr($p->total) }}</b></td><td>{{ strtoupper($p->method) }}</td>
        <td><span class="chip {{ $p->status === 'paid' ? 'ok' : ($p->status === 'failed' ? 'bad' : 'wait') }}">{{ __(ucfirst($p->status)) }}</span></td>
        <td>@if($p->status === 'paid')<a class="btn sm ghost" href="{{ route('billing.invoice', $p) }}" target="_blank">{{ __('Invoice') }}</a>@endif</td></tr>
    @empty<tr><td colspan="8" class="empty">{{ __('No payments yet.') }}</td></tr>@endforelse
    </tbody></table></div>
</section>

<form method="POST" action="{{ route('platform.tenants.destroy', $tenant) }}" class="card stack" style="border-color:#e7b4a6">@csrf @method('DELETE')
    <h2>{{ __('Delete this broker') }}</h2>
    <p class="small muted" style="margin:0">{{ __('Deletes the account and every lead, property, deal, message and setting in it. This cannot be undone. Pausing the account is usually better.') }}</p>
    <div class="row"><input class="input" name="confirm" style="max-width:240px" placeholder="{{ __('Type :s to confirm', ['s' => $tenant->slug]) }}" aria-label="{{ __('Confirm') }}"><button class="btn ghost" style="color:#9A2B14">{{ __('Delete permanently') }}</button></div>
</form>
@endsection
