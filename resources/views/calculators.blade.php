@extends('layouts.app')
@section('content')
@php $M = fn($v) => \App\Support\Money::inr($v); @endphp
<div class="grid g2">
    <form class="card stack" method="GET">
        <h2>{{ __('Price: rate × area') }}</h2>
        <div class="grid g2">
            <x-field name="rate" type="number" step="any" :label="__('Rate (₹ per unit)')" :value="$rate ?: ''"/>
            <x-field name="area" type="number" step="any" :label="__('Area')" :value="$area ?: ''"/>
            <x-field name="unit" :label="__('Unit')" :value="request('unit', 'sqyd')" :options="collect($units)->mapWithKeys(fn($v, $k) => [$k => \App\Support\Area::label($k)])"/>
            <x-field name="plc" type="number" step="any" :label="__('PLC / corner %')" :value="$plc ?: ''"/>
            <x-field name="extra" type="number" step="any" :label="__('Other charges (₹)')" :value="$extra ?: ''"/>
        </div>
        <table class="table"><tr><td>{{ __('Base') }}</td><td class="num">{{ $M($base) }}</td></tr><tr><td>{{ __('PLC') }}</td><td class="num">{{ $M($base * $plc / 100) }}</td></tr><tr><td>{{ __('Other charges') }}</td><td class="num">{{ $M($extra) }}</td></tr><tr><td><b>{{ __('Total') }}</b></td><td class="num"><b>{{ $M($total) }}</b></td></tr></table>

        <h2>{{ __('Stamp duty and registration') }}</h2>
        <div class="grid g2">
            <x-field name="place" :label="__('Area / sector')" :value="$place" :options="$places->mapWithKeys(fn($p) => [$p => $p])" :empty="__('Default rates')"/>
            <x-field name="category" :label="__('Buyer')" :value="$category" :options="['male' => __('Male'), 'female' => __('Female'), 'joint' => __('Joint (male + female)'), 'any' => __('Any')]"/>
            <x-field name="value" type="number" step="any" :label="__('Deed value (₹)')" :value="$deedValue ?: ''" :hint="__('Defaults to the total above')"/>
        </div>
        <table class="table">
            <tr><td>{{ __('Value by circle rate') }}</td><td class="num">{{ $circleValue ? $M($circleValue) : '—' }}</td></tr>
            <tr><td>{{ __('Duty is charged on the higher value') }}</td><td class="num">{{ $M($taxable) }}</td></tr>
            <tr><td>{{ __('Stamp duty') }} {{ $stampRule ? '('.$stampRule->value.'%)' : '' }}</td><td class="num">{{ $M($stamp) }}</td></tr>
            <tr><td>{{ __('Registration') }} {{ $regRule ? '('.$regRule->value.'%)' : '' }}</td><td class="num">{{ $M($reg) }}</td></tr>
            <tr><td><b>{{ __('Total cost to buyer') }}</b></td><td class="num"><b>{{ $M($deedValue + $stamp + $reg) }}</b></td></tr>
        </table>
        @if(! $stampRule)<div class="alert info small">{{ __('No stamp duty rates saved yet. The owner can add them in Settings → Circle rates & stamp duty.') }}</div>@endif
        <p class="xs muted" style="margin:0">{{ __('Estimate only. Rates come from your own rate table; confirm with the sub-registrar office before payment.') }}</p>
        <button class="btn primary">{{ __('Calculate') }}</button>
    </form>

    <div class="stack">
        <form class="card stack" method="GET">
            <h2>{{ __('Land area converter') }}</h2>
            <div class="grid g2">
                <x-field name="conv_value" type="number" step="any" :label="__('Value')" :value="request('conv_value')"/>
                <x-field name="conv_unit" :label="__('From')" :value="request('conv_unit', 'marla')" :options="collect($units)->mapWithKeys(fn($v, $k) => [$k => \App\Support\Area::label($k)])"/>
            </div>
            <button class="btn">{{ __('Convert') }}</button>
            @if($conv)
                <table class="table">@foreach($conv as $u => $v)<tr><td>{{ \App\Support\Area::label($u) }}</td><td class="num"><b>{{ rtrim(rtrim(number_format($v, 4), '0'), '.') }}</b></td></tr>@endforeach</table>
            @endif
            <p class="xs muted" style="margin:0">{{ __('1 marla = :m sq ft, 1 kanal = 20 marla, 1 bigha = :b sq ft. The owner can change these in Settings → Area units.', ['m' => $units['marla'], 'b' => $units['bigha']]) }}</p>
        </form>
        <section class="card stack" id="excel">
            <h2>{{ __('Quick sheet') }}</h2>
            <p class="xs muted" style="margin:0">{{ __('Type numbers or formulas like =A1*B1. Saved on this device.') }}</p>
            <div class="table-wrap"><table class="table" id="sheet"></table></div>
        </section>
    </div>
</div>
@push('scripts')
<script>
(function(){
  const t=document.getElementById('sheet'); if(!t) return; const R=8,C=['A','B','C','D'];
  let data={}; try{data=JSON.parse(localStorage.getItem('noor_sheet')||'{}')}catch(e){}
  const val=(ref,seen=new Set())=>{const raw=data[ref]||'';if(!raw.startsWith('='))return parseFloat(raw)||0;if(seen.has(ref))return 0;seen.add(ref);
    const expr=raw.slice(1).toUpperCase().replace(/SUM\(([A-D])(\d+):([A-D])(\d+)\)/g,(m,a,b,c,d)=>{let s=[];for(let ci=C.indexOf(a);ci<=C.indexOf(c);ci++)for(let r=+b;r<=+d;r++)s.push(C[ci]+r);return '('+s.join('+')+')'}).replace(/([A-D])(\d+)/g,(m)=>'('+val(m,seen)+')');
    if(!/^[\d+\-*/().\s]*$/.test(expr))return NaN;try{return Function('return '+expr)()}catch(e){return NaN}};
  const render=()=>{let h='<tr><th></th>'+C.map(c=>'<th>'+c+'</th>').join('')+'</tr>';for(let r=1;r<=R;r++){h+='<tr><th>'+r+'</th>';for(const c of C){const ref=c+r;const raw=data[ref]||'';const shown=raw.startsWith('=')?(isNaN(val(ref))?'#ERR':Math.round(val(ref)*100)/100):raw;h+=`<td style="padding:2px"><input class="input" style="min-height:36px;padding:4px 8px" data-ref="${ref}" value="${String(shown).replace(/"/g,'&quot;')}" data-raw="${raw.replace(/"/g,'&quot;')}" aria-label="${ref}"></td>`}h+='</tr>'}t.innerHTML=h};
  t.addEventListener('focusin',e=>{if(e.target.dataset.raw!==undefined)e.target.value=e.target.dataset.raw});
  t.addEventListener('focusout',e=>{const ref=e.target.dataset.ref;if(!ref)return;data[ref]=e.target.value;try{localStorage.setItem('noor_sheet',JSON.stringify(data))}catch(_){}render()});
  render();
})();
</script>
@endpush
@endsection
