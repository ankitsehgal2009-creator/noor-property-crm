@php $P = fn($k, $d = null) => \App\Models\Setting::platform($k, $d); $t = $p->tenant; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Tax invoice') }} {{ $p->invoice_no }}</title><meta name="robots" content="noindex">
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Devanagari",sans-serif;color:#1E1B18;margin:0;background:#f4f1ec}
.page{max-width:780px;margin:24px auto;background:#fff;padding:36px;border-radius:12px;box-shadow:0 4px 18px rgba(0,0,0,.06)}
h1{margin:0;font-size:22px}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{text-align:left;padding:10px;border-bottom:1px solid #eee;font-size:14px}th{color:#666;font-weight:600}
.r{text-align:right}.muted{color:#666;font-size:13px}.grid{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-top:22px}.tot td{font-weight:700;font-size:16px}
.btn{display:inline-block;padding:9px 16px;border-radius:8px;background:#C2560E;color:#fff;text-decoration:none;border:0;font-weight:600;cursor:pointer}
@media print{body{background:#fff}.page{box-shadow:none;margin:0}.no-print{display:none}}
</style></head>
<body><div class="page">
    <div class="grid" style="margin-top:0;align-items:flex-start">
        <div>@if($P('platform_logo'))<img src="{{ asset('storage/'.$P('platform_logo')) }}" alt="" style="height:44px"><br>@endif
            <b>{{ $P('platform_invoice_name') ?: $P('platform_name', 'NOOR Property CRM') }}</b>
            <div class="muted" style="white-space:pre-line">{{ $P('platform_invoice_address') }}</div>
            @if($P('platform_invoice_gstin'))<div class="muted">GSTIN: {{ $P('platform_invoice_gstin') }}</div>@endif</div>
        <div class="r"><h1>{{ $P('platform_invoice_gstin') ? __('Tax invoice') : __('Invoice') }}</h1><div class="muted">{{ $p->invoice_no }}<br>{{ $p->paid_at?->format('d M Y') }}</div></div>
    </div>
    <div class="grid"><div><div class="muted">{{ __('Billed to') }}</div><b>{{ $t->name }}</b><div class="muted">{{ $t->owner_name }}<br>{{ $t->city }}<br>{{ $t->email }} · {{ $t->phone }}@if($t->gstin)<br>GSTIN: {{ $t->gstin }}@endif</div></div>
        <div class="r"><div class="muted">{{ __('Paid by') }}</div><b>{{ strtoupper($p->method) }}</b><div class="muted">{{ $p->reference ?: $p->razorpay_payment_id }}</div></div></div>
    <table>
        <thead><tr><th>{{ __('Description') }}</th><th>{{ __('Period') }}</th><th class="r">{{ __('Amount') }}</th></tr></thead>
        <tbody>
            <tr><td>{{ $P('platform_name', 'NOOR Property CRM') }} – {{ $p->plan?->name }} {{ __('plan') }} ({{ __($p->cycle === 'yearly' ? 'yearly' : 'monthly') }})<div class="muted">SAC 998314</div></td>
                <td>{{ $p->period_start?->format('d M Y') }} – {{ $p->period_end?->format('d M Y') }}</td><td class="r">₹{{ number_format($p->amount, 2) }}</td></tr>
            @if($p->tax > 0)<tr><td colspan="2" class="r">{{ __('GST') }} ({{ round($p->tax * 100 / max(0.01, $p->amount)) }}%)</td><td class="r">₹{{ number_format($p->tax, 2) }}</td></tr>@endif
            <tr class="tot"><td colspan="2" class="r">{{ __('Total paid') }}</td><td class="r">₹{{ number_format($p->total, 2) }}</td></tr>
        </tbody>
    </table>
    <p class="muted" style="margin-top:24px">{{ __('Thank you for your business.') }} @if($P('platform_support_email')){{ __('Questions:') }} {{ $P('platform_support_email') }}@endif</p>
    <p class="muted" style="font-size:11px">{{ $P('platform_credit_text', 'Designed & Developed By Er. Ankit Sehgal') }}</p>
    <p class="no-print"><button class="btn" onclick="window.print()">{{ __('Print / save as PDF') }}</button></p>
</div></body></html>
