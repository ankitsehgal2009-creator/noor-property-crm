@extends('layouts.app')
@section('content')
@php $st = $tenant->state(); $P = fn($k, $d = null) => \App\Models\Setting::platform($k, $d); @endphp
<section class="grid g3">
    <div class="card kpi"><span class="label">{{ __('Your plan') }}</span><div class="value">{{ $tenant->plan?->name ?? '—' }}</div>
        <span class="note">{{ \App\Support\Money::inr($tenant->price()) }} / {{ __($tenant->billing_cycle === 'yearly' ? 'year' : 'month') }} + GST</span></div>
    <div class="card kpi"><span class="label">{{ __('Status') }}</span><div class="value" style="font-size:1.3rem">@include('platform._state', ['t' => $tenant])</div>
        <span class="note">@if($tenant->accessEndsAt()){{ $tenant->onTrial() ? __('Trial ends :d', ['d' => $tenant->accessEndsAt()->format('d M Y')]) : __('Paid till :d', ['d' => $tenant->accessEndsAt()->format('d M Y')]) }}@else{{ __('No end date') }}@endif</span></div>
    <div class="card kpi"><span class="label">{{ __('Days left') }}</span><div class="value">{{ $tenant->daysLeft() === null ? '∞' : max(0, $tenant->daysLeft()) }}</div>
        <span class="note">{{ $st === 'grace' ? __('Renew now – the CRM locks in a few days.') : ($st === 'expired' ? __('Renew to unlock your CRM.') : __('We remind you 7, 3 and 1 day before.')) }}</span></div>
</section>

@if(in_array($st, ['expired', 'grace'], true))<div class="alert bad">{{ __('Your plan has ended. Your data is safe — renew below to continue.') }}</div>@endif

<section class="card stack">
    <div class="row between"><h2>{{ __('Usage this month') }}</h2></div>
    <div class="grid g3">
    @foreach(\App\Models\Plan::LIMITS as $k => $label)
        @php $u = $usage[$k]; $pct = $u['max'] ? min(100, round($u['used'] * 100 / max(1, $u['max']))) : 0; @endphp
        <div><div class="row between small"><span>{{ __($label) }}</span><b>{{ number_format($u['used']) }}{{ $u['max'] ? ' / '.number_format($u['max']) : '' }}</b></div>
            <div class="meter"><i style="width:{{ $u['max'] ? $pct : 4 }}%;{{ $pct >= 90 ? 'background:#c2410c' : '' }}"></i></div>@unless($u['max'])<span class="xs muted">{{ __('No limit') }}</span>@endunless</div>
    @endforeach
    </div>
</section>

<section class="stack">
    <div class="row between"><h2>{{ __('Renew or change plan') }}</h2>
        <div class="seg" role="group" aria-label="{{ __('Billing period') }}"><a href="#" data-cycle="monthly" class="{{ $tenant->billing_cycle !== 'yearly' ? 'on' : '' }}">{{ __('Monthly') }}</a><a href="#" data-cycle="yearly" class="{{ $tenant->billing_cycle === 'yearly' ? 'on' : '' }}">{{ __('Yearly') }}</a></div></div>
    <div class="plan-cards">
    @foreach($plans as $p)
        @php $isCur = $p->id === $tenant->plan_id; $m = $isCur && $tenant->custom_price !== null && $tenant->billing_cycle === 'monthly' ? $tenant->custom_price : $p->price_monthly; $y = $isCur && $tenant->custom_price !== null && $tenant->billing_cycle === 'yearly' ? $tenant->custom_price : $p->price_yearly; @endphp
        <div class="card plan-card {{ $isCur ? 'current' : '' }}">
            <div class="row between"><h2>{{ $p->name }}</h2>@if($isCur)<span class="chip">{{ __('Current') }}</span>@endif</div>
            <span class="small muted">{{ $p->tagline }}</span>
            <div><span class="price" data-m="{{ \App\Support\Money::inr($m) }}" data-y="{{ \App\Support\Money::inr($y) }}">{{ \App\Support\Money::inr($tenant->billing_cycle === 'yearly' ? $y : $m) }}</span> <span class="small muted" data-per>/ {{ __($tenant->billing_cycle === 'yearly' ? 'year' : 'month') }}</span> <span class="xs muted">+ {{ $billing->taxPct() }}% GST</span></div>
            <ul>
                @foreach(\App\Models\Plan::LIMITS as $k => $label)<li>{{ $p->{$k} ? number_format($p->{$k}) : __('Unlimited') }} {{ \App\Models\Plan::limitText($k) }}</li>@endforeach
                <li>{{ count($p->features ?? array_keys(\App\Support\Feature::ALL)) }} {{ __('modules') }}@if($p->white_label) · {{ __('white label') }}@endif</li>
            </ul>
            <button class="btn {{ $isCur ? 'primary' : '' }}" data-pay="{{ $p->id }}" style="margin-top:auto">{{ $isCur ? __('Renew') : __('Switch to :p', ['p' => $p->name]) }}</button>
        </div>
    @endforeach
    </div>
    @unless($billing->razorpayReady())
        <div class="card small">{{ __('Online payment is not switched on yet. Pay by UPI or bank transfer and send the reference to :c — your plan is extended as soon as it is received.', ['c' => $P('platform_support_phone') ?: $P('platform_support_email', __('support'))]) }}
            @if($P('platform_upi_id'))<div style="margin-top:6px"><b>UPI:</b> {{ $P('platform_upi_id') }}</div>@endif
            @if($P('platform_bank_details'))<div style="white-space:pre-line;margin-top:6px">{{ $P('platform_bank_details') }}</div>@endif</div>
    @endunless
    <p class="xs muted" style="margin:0" id="payMsg" role="status"></p>
</section>

<section class="card flush"><div class="card-head"><h2>{{ __('Invoices') }}</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Period') }}</th><th>{{ __('Total') }}</th><th></th></tr></thead><tbody>
    @forelse($payments as $p)<tr><td>{{ $p->invoice_no }}</td><td>{{ $p->paid_at?->format('d M Y') }}</td><td>{{ $p->plan?->name }}</td><td class="small">{{ $p->period_start?->format('d M y') }} – {{ $p->period_end?->format('d M y') }}</td><td><b>{{ \App\Support\Money::inr($p->total) }}</b></td>
        <td><a class="btn sm ghost" href="{{ route('billing.invoice', $p) }}" target="_blank">{{ __('View / print') }}</a></td></tr>
    @empty<tr><td colspan="6" class="empty">{{ __('No invoices yet.') }}</td></tr>@endforelse
    </tbody></table></div>
</section>

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
<script>
(function () {
  let cycle = @json($tenant->billing_cycle === 'yearly' ? 'yearly' : 'monthly');
  const msg = document.getElementById('payMsg');
  const per = { monthly: @json(__('month')), yearly: @json(__('year')) };
  document.querySelectorAll('[data-cycle]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault(); cycle = a.dataset.cycle;
    document.querySelectorAll('[data-cycle]').forEach((b) => b.classList.toggle('on', b === a));
    document.querySelectorAll('.price[data-m]').forEach((p) => { p.textContent = cycle === 'yearly' ? p.dataset.y : p.dataset.m; });
    document.querySelectorAll('[data-per]').forEach((p) => { p.textContent = '/ ' + per[cycle]; });
  }));
  const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) })
    .then(async (r) => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || 'Error'); return j; });
  document.querySelectorAll('[data-pay]').forEach((btn) => btn.addEventListener('click', async () => {
    msg.textContent = ''; btn.disabled = true;
    try {
      const o = await post(@json(route('billing.checkout')), { plan_id: btn.dataset.pay, cycle });
      if (!window.Razorpay) throw new Error(@json(__('Could not load the payment window. Check your internet and try again.')));
      const rz = new Razorpay({ key: o.key, order_id: o.order_id, amount: o.amount, currency: o.currency, name: o.name, description: o.description, prefill: o.prefill,
        theme: { color: getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#C2560E' },
        handler: async (res) => { try { const v = await post(o.verify_url, res); location.href = v.redirect; } catch (e) { msg.textContent = e.message; } },
        modal: { ondismiss: () => { btn.disabled = false; } } });
      rz.open();
    } catch (e) { msg.textContent = e.message; btn.disabled = false; }
  }));
})();
</script>
@endpush
@endsection
