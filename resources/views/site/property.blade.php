@php
    $S = fn($k, $d = null) => \App\Models\Setting::get($k, $d); $show = $S('site_show_prices', true);
    $desc = $p->seo_approved || ! $S('seo_require_approval', true) ? $p->displayDescription() : null;
@endphp
@extends('site.layout', ['seoTitle' => ($p->seo_title ?: $p->title).' · '.$S('business_name', 'NOOR Property'), 'seoDesc' => $p->seo_description, 'ogImage' => $p->coverUrl(), 'canonical' => route('public.property', $p->slug), 'noindex' => $share ? true : null])
@section('content')
<main class="site-wrap stack" style="gap:24px">
    @if($share)<div class="alert info">{{ __('Selected for :name by your property advisor', ['name' => $share->client_name]) }}</div>@endif
    <div class="cols">
        <div class="col-main">
            <div class="gallery" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
                @forelse($p->images as $i => $img)<figure style="{{ $i === 0 ? 'grid-column:1/-1;aspect-ratio:16/9' : '' }}"><a href="{{ $img->url() }}" target="_blank"><img src="{{ $i === 0 ? $img->url() : $img->thumbUrl() }}" alt="{{ $img->alt }}" @if($i) loading="lazy" @endif></a></figure>@empty<figure style="grid-column:1/-1;aspect-ratio:16/9;background:linear-gradient(150deg,#E9D9C6,#8E7258)"></figure>@endforelse
            </div>
            <div>
                <div class="row" style="margin-bottom:8px"><span class="chip">{{ __($p->type) }}</span>@if($p->corner)<span class="chip warm">{{ __('Corner') }}</span>@endif @if($p->park_facing)<span class="chip ok">{{ __('Park facing') }}</span>@endif<span class="chip {{ $p->status === 'available' ? 'ok' : 'bad' }}">{{ __($p->status) }}</span></div>
                <h1 class="serif" style="font-size:clamp(26px,4vw,38px)">{{ $p->displayTitle() }}</h1>
                <p class="muted" style="margin:6px 0 0">{{ $p->hide_address ? trim($p->sector.', '.$p->city, ', ') : ($p->address ?: trim($p->sector.', '.$p->city, ', ')) }}</p>
            </div>
            <div class="grid g4">
                @foreach(array_filter([__('Area') => $p->areaLabel(), __('Facing') => $p->facing, __('Road width') => $p->road_width, __('Bedrooms') => $p->bedrooms, __('Ownership') => $p->ownership]) as $k => $v)<div class="card" style="padding:12px 14px"><div class="xs muted">{{ $k }}</div><b>{{ $v }}</b></div>@endforeach
            </div>
            @if($desc)<section class="card"><h2 style="margin-bottom:8px">{{ __('About this property') }}</h2><p style="white-space:pre-line;margin:0">{{ $desc }}</p></section>@endif
            @if($p->amenities)<section class="card"><h2 style="margin-bottom:8px">{{ __('Amenities') }}</h2><div class="row">@foreach($p->amenities as $a)<span class="chip grey">{{ $a }}</span>@endforeach</div></section>@endif
            @if($p->video_url)<a href="{{ $p->video_url }}" target="_blank" rel="noopener" class="btn">{{ __('Watch video / 360° tour') }}</a>@endif
            @if($p->lat && $p->lng)<section class="card"><h2 style="margin-bottom:8px">{{ __('Location') }}</h2><a class="btn" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $p->hide_address ? round($p->lat, 2) : $p->lat }},{{ $p->hide_address ? round($p->lng, 2) : $p->lng }}">{{ __('Open in Google Maps') }}</a>@if($p->hide_address)<p class="xs muted">{{ __('Approximate location. Exact address shared on request.') }}</p>@endif</section>@endif
        </div>
        <aside class="col-side">
            <section class="card">
                @if($show && $p->rate)
                    <div class="xs muted">{{ __('Rate') }}</div>
                    <div class="serif" style="font-size:30px;font-weight:700">{{ \App\Support\Money::inr($p->rate) }} <span style="font-family:inherit;font-size:14px" class="muted">/ {{ \App\Support\Area::label($p->area_unit) }}</span></div>
                    <table class="table" style="margin-top:8px">
                        <tr><td>{{ __('Base: rate × area') }}</td><td class="num">{{ \App\Support\Money::inr($p->rate * $p->area) }}</td></tr>
                        @if($p->plc_pct > 0)<tr><td>{{ __('PLC / corner (:p%)', ['p' => $p->plc_pct + 0]) }}</td><td class="num">{{ \App\Support\Money::inr($p->rate * $p->area * $p->plc_pct / 100) }}</td></tr>@endif
                        @if($p->extra_charges > 0)<tr><td>{{ __('Other charges') }}</td><td class="num">{{ \App\Support\Money::inr($p->extra_charges) }}</td></tr>@endif
                        <tr><td><b>{{ __('Total') }}</b></td><td class="num"><b>{{ \App\Support\Money::inr($p->total_price) }}</b></td></tr>
                    </table>
                    <p class="xs muted" style="margin:6px 0 0">{{ __('Stamp duty and registration are extra. Confirm with the registry before payment.') }}</p>
                @elseif($show && $p->total_price)
                    <div class="serif" style="font-size:30px;font-weight:700">{{ \App\Support\Money::short($p->total_price) }}</div>
                @else
                    <div class="serif" style="font-size:24px;font-weight:700">{{ __('Call for price') }}</div>
                @endif
            </section>
            <section class="card stack">
                <h2>{{ __('Interested? Talk to us') }}</h2>
                @if($S('business_whatsapp') || $S('business_phone'))<a class="btn wa block" target="_blank" rel="noopener" href="{{ \App\Services\WhatsAppService::link($S('business_whatsapp') ?: $S('business_phone'), __('Hello, I am interested in :t (:c) :url', ['t' => $p->title, 'c' => $p->code, 'url' => route('public.property', $p->slug)])) }}">{{ __('Chat on WhatsApp') }}</a>@endif
                @include('site.enquiry', ['property' => $p])
            </section>
        </aside>
    </div>
    @if($similar->count())
    <section><h2 class="serif" style="font-size:24px;margin-bottom:12px">{{ $share ? __('Also picked for you') : __('Similar properties') }}</h2><div class="prop-grid">@foreach($similar as $sp)@include('site.card', ['p' => $sp])@endforeach</div></section>
    @endif
</main>
@push('head')<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>@endpush
@endsection
