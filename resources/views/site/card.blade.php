@php $show = \App\Models\Setting::get('site_show_prices', true); @endphp
<a class="prop-card" href="{{ route('public.property', $p->slug) }}">
    <div class="ph">@if($p->images->first())<img src="{{ $p->images->first()->thumbUrl() }}" alt="{{ $p->images->first()->alt }}" loading="lazy">@endif
        @if($p->status !== 'available')<span class="chip bad">{{ __($p->status) }}</span>@elseif($p->featured)<span class="chip">{{ __('Featured') }}</span>@endif</div>
    <div class="body">
        <span class="xs muted">{{ __($p->type) }} · {{ $p->purpose === 'rent' ? __('For rent') : __('For sale') }}</span>
        <b>{{ $p->displayTitle() }}</b>
        <span class="small muted">{{ trim($p->sector.', '.$p->city, ', ') }} · {{ $p->areaLabel() }}</span>
        <span class="price" style="margin-top:auto;color:var(--accent-ink)">{{ $show ? ($p->rate ? \App\Support\Money::inr($p->rate).' / '.\App\Support\Area::label($p->area_unit) : \App\Support\Money::short($p->total_price)) : __('Call for price') }}</span>
    </div>
</a>
