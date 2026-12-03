@extends('layouts.app')
@section('actions')
    @if($p->is_public)<a href="{{ route('public.property', $p->slug) }}" target="_blank" class="btn"><x-icon name="external" :size="16"/>{{ __('Website') }}</a>@endif
    <a href="{{ \App\Services\WhatsAppService::link('', $p->title.' – '.\App\Support\Money::short($p->total_price).' – '.route('public.property', $p->slug)) }}" target="_blank" rel="noopener" class="btn wa">{{ __('Share') }}</a>
    @unless(auth()->user()->isPartner())<a href="{{ route('properties.edit', $p) }}" class="btn"><x-icon name="edit" :size="16"/>{{ __('Edit') }}</a>@endunless
@endsection
@section('content')
<div class="cols">
    <div class="col-main">
        <section class="card">
            @if($p->images->count())
                <div class="gallery">
                    @foreach($p->images as $img)
                        <figure><a href="{{ $img->url() }}" target="_blank"><img src="{{ $img->thumbUrl() }}" alt="{{ $img->alt }}" loading="lazy"></a>
                            @unless(auth()->user()->isPartner())<form method="POST" action="{{ route('properties.images.delete', [$p, $img]) }}">@csrf @method('DELETE')<button class="icon-btn" style="width:34px;height:34px" aria-label="{{ __('Remove photo') }}" data-confirm="{{ __('Remove this photo?') }}"><x-icon name="trash" :size="14"/></button></form>@endunless
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="empty">{{ __('No photos yet.') }}</div>
            @endif
            @unless(auth()->user()->isPartner())
            <form method="POST" action="{{ route('properties.images', $p) }}" enctype="multipart/form-data" class="row" style="margin-top:12px">@csrf
                <input type="file" name="images[]" accept="image/*" multiple class="input" style="max-width:340px" required aria-label="{{ __('Photos') }}">
                <button class="btn sm"><x-icon name="upload" :size="16"/>{{ __('Upload with watermark') }}</button>
            </form>
            @endunless
        </section>
        <section class="card">
            <div class="grid g3">
                <div><div class="xs muted">{{ __('Type') }}</div><b>{{ __($p->type) }} · {{ $p->purpose === 'rent' ? __('Rent') : __('Sale') }}</b></div>
                <div><div class="xs muted">{{ __('Area') }}</div><b>{{ $p->areaLabel() ?: '—' }}</b></div>
                <div><div class="xs muted">{{ __('Rate') }}</div><b>{{ $p->rate ? \App\Support\Money::inr($p->rate).' / '.\App\Support\Area::label($p->area_unit) : '—' }}</b></div>
                <div><div class="xs muted">{{ __('Total') }}</div><b style="font-size:18px">{{ \App\Support\Money::inr($p->total_price) }}</b></div>
                <div><div class="xs muted">{{ __('Facing / road') }}</div><b>{{ trim(($p->facing ?: '').' '.($p->road_width ? '· '.$p->road_width : '')) ?: '—' }}</b></div>
                <div><div class="xs muted">{{ __('Status') }}</div>
                    @unless(auth()->user()->isPartner())
                        <form method="POST" action="{{ route('properties.status', $p) }}">@csrf<select name="status" class="input" data-autosubmit aria-label="{{ __('Status') }}">@foreach(\App\Models\Property::STATUSES as $s)<option value="{{ $s }}" @selected($p->status === $s)>{{ __($s) }}</option>@endforeach</select></form>
                    @else<b>{{ __($p->status) }}</b>@endunless
                </div>
            </div>
            <div class="row" style="margin-top:12px">@if($p->corner)<span class="chip">{{ __('Corner') }}</span>@endif @if($p->park_facing)<span class="chip">{{ __('Park facing') }}</span>@endif @foreach($p->amenities ?? [] as $a)<span class="chip grey">{{ $a }}</span>@endforeach</div>
            @if($p->displayDescription())<p style="white-space:pre-line;margin:14px 0 0">{{ $p->displayDescription() }}</p>@endif
            @unless(auth()->user()->isPartner())
                @if(\App\Support\Feature::on('ai'))
                <form method="POST" action="{{ route('properties.ai', $p) }}" style="margin-top:12px">@csrf<button class="btn sm"><x-icon name="assistant" :size="16"/>{{ __('Write description with AI (English + Hindi)') }}</button></form>
                @endif
                @if(! $p->seo_approved && $p->description)<p class="alert info small" style="margin-top:10px">{{ __('Description is waiting for approval before it shows on the website. Edit the property and tick "Description approved".') }}</p>@endif
            @endunless
        </section>
        @if($p->priceHistory->count() > 1)
        <section class="card"><h2 style="margin-bottom:8px">{{ __('Price history') }}</h2>
            @foreach($p->priceHistory->sortByDesc('id')->take(6) as $h)<div class="row between small" style="padding:4px 0"><span>{{ $h->created_at->format('d M Y') }}</span><b>{{ \App\Support\Money::inr($h->total_price) }}</b></div>@endforeach
        </section>
        @endif
    </div>
    <div class="col-side">
        @unless(auth()->user()->isPartner())
        <section class="card">
            <div class="card-head"><h2>{{ __('Matching buyers') }} ({{ $matches->count() }})</h2></div>
            @forelse($matches as $l)
                <div class="row between" style="padding:8px 0;border-top:1px solid var(--border);flex-wrap:nowrap">
                    <div style="min-width:0"><a href="{{ route('leads.show', $l) }}" style="font-weight:700">{{ $l->name }}</a><div class="xs muted">{{ $l->budgetLabel() }} · {{ __($l->stage) }}</div></div>
                    <a class="btn wa sm" target="_blank" rel="noopener" href="{{ \App\Services\WhatsAppService::link($l->phone, __('Hello :name, a property that fits your requirement: :t – :url', ['name' => $l->name, 't' => $p->title, 'url' => route('public.property', $p->slug)])) }}">WhatsApp</a>
                </div>
            @empty
                <p class="small muted">{{ __('No open leads match this property yet.') }}</p>
            @endforelse
        </section>
        @if(\App\Support\Feature::on('ads') || \App\Support\Feature::on('marketing'))
        <section class="card stack">
            <h2>{{ __('Promote') }}</h2>
            @if(\App\Support\Feature::on('ads'))<a href="{{ route('campaigns.create', ['property' => $p->id]) }}" class="btn block"><x-icon name="campaigns" :size="18"/>{{ __('Run an Instagram / Facebook ad') }}</a>@endif
            @if(\App\Support\Feature::on('marketing'))<a href="{{ route('marketing.index', ['property' => $p->id]) }}" class="btn block"><x-icon name="marketing" :size="18"/>{{ __('Make a poster / post') }}</a>@endif
        </section>
        @endif
        @if($showContact && $p->contact)
        <section class="dark-card"><h2 style="margin-bottom:6px">{{ __('Owner / broker') }}</h2><b>{{ $p->contact->name }}</b>@if($p->contact->firm)<div class="small muted">{{ $p->contact->firm }}</div>@endif<div class="row" style="margin-top:8px"><a class="btn sm" href="tel:{{ $p->contact->phone }}">{{ $p->contact->phone }}</a></div></section>
        @endif
        <section class="card small"><h2 style="margin-bottom:6px">{{ __('Website') }}</h2>
            <div>{{ $p->is_public ? __('Visible on website') : __('Hidden from website') }} · {{ trans_choice(':n view|:n views', $p->views, ['n' => $p->views]) }}</div>
            <div class="muted" style="margin-top:6px"><b>{{ $p->seo_title }}</b><br>{{ $p->seo_description }}</div>
        </section>
        @endunless
    </div>
</div>
@endsection
