@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $p->exists ? route('properties.update', $p) : route('properties.store') }}" enctype="multipart/form-data" class="stack" data-price-calc>
    @csrf @if($p->exists) @method('PUT') @endif
    <section class="card stack">
        <h2>{{ __('Basics') }}</h2>
        <div class="form-grid">
            <x-field name="title" :label="__('Title (English)')" :value="$p->title" required class="wide" :placeholder="__('e.g. 250 sq yd corner plot, Sector 5')"/>
            <x-field name="title_hi" :label="__('Title (Hindi)')" :value="$p->title_hi" class="wide"/>
            <x-field name="purpose" :label="__('For')" :value="$p->purpose" :options="['sale' => __('Sale'), 'rent' => __('Rent')]"/>
            <x-field name="type" :label="__('Type')" :value="$p->type" :options="collect(\App\Models\Property::TYPES)->mapWithKeys(fn($t) => [$t => __($t)])"/>
            <x-field name="status" :label="__('Status')" :value="$p->status" :options="collect(\App\Models\Property::STATUSES)->mapWithKeys(fn($t) => [$t => __($t)])"/>
            <x-field name="contact_id" :label="__('Owner / broker')" :value="$p->contact_id" :options="$contacts->mapWithKeys(fn($c) => [$c->id => $c->name.($c->firm ? ' ('.$c->firm.')' : '')])" :empty="__('None')"/>
        </div>
    </section>
    <section class="card stack">
        <h2>{{ __('Location') }}</h2>
        <div class="form-grid">
            <x-field name="city" :label="__('City')" :value="$p->city" required/>
            <x-field name="sector" :label="__('Sector / area')" :value="$p->sector"/>
            <x-field name="address" :label="__('Full address')" :value="$p->address" class="wide"/>
            <x-field name="lat" :label="__('Latitude (map pin)')" :value="$p->lat" step="any" type="number"/>
            <x-field name="lng" :label="__('Longitude (map pin)')" :value="$p->lng" step="any" type="number"/>
            <x-check name="hide_address" :label="__('Hide exact address on the website (show sector only)')" :checked="$p->hide_address"/>
        </div>
    </section>
    <section class="card stack">
        <h2>{{ __('Size and price') }}</h2>
        <div class="form-grid">
            <x-field name="area" type="number" step="any" :label="__('Area')" :value="$p->area" inputmode="decimal"/>
            <x-field name="area_unit" :label="__('Unit')" :value="$p->area_unit" :options="collect(\App\Support\Area::units())->mapWithKeys(fn($v, $k) => [$k => \App\Support\Area::label($k)])"/>
            <x-field name="rate" type="number" step="any" :label="__('Rate (₹ per unit)')" :value="$p->rate" inputmode="decimal"/>
            <x-field name="plc_pct" type="number" step="any" :label="__('PLC / corner %')" :value="$p->plc_pct" inputmode="decimal"/>
            <x-field name="extra_charges" type="number" step="any" :label="__('Other charges (₹)')" :value="$p->extra_charges" inputmode="decimal" :hint="__('EDC, club, parking etc.')"/>
            <div class="field"><span>{{ __('Total price') }}</span><div class="input" style="display:flex;align-items:center;font-weight:800" data-price-out>—</div></div>
        </div>
    </section>
    <section class="card stack">
        <h2>{{ __('Details') }}</h2>
        <div class="form-grid">
            <x-field name="bedrooms" type="number" :label="__('Bedrooms')" :value="$p->bedrooms"/>
            <x-field name="bathrooms" type="number" :label="__('Bathrooms')" :value="$p->bathrooms"/>
            <x-field name="facing" :label="__('Facing')" :value="$p->facing" :placeholder="__('e.g. East')"/>
            <x-field name="road_width" :label="__('Road width')" :value="$p->road_width" :placeholder="__('e.g. 40 ft')"/>
            <x-field name="ownership" :label="__('Ownership')" :value="$p->ownership" :placeholder="__('Freehold, GMADA allotment…')"/>
            <x-field name="video_url" type="url" :label="__('Video / 360° tour link')" :value="$p->video_url"/>
            <x-check name="corner" :label="__('Corner')" :checked="$p->corner"/>
            <x-check name="park_facing" :label="__('Park facing')" :checked="$p->park_facing"/>
            <x-field name="amenities" :label="__('Amenities')" :value="implode(', ', $p->amenities ?? [])" class="wide" :hint="__('Comma separated')"/>
            <x-field name="description" type="textarea" :label="__('Description (English)')" :value="$p->description" class="wide" rows="4"/>
            <x-field name="description_hi" type="textarea" :label="__('Description (Hindi)')" :value="$p->description_hi" class="wide" rows="4"/>
        </div>
    </section>
    <section class="card stack">
        <h2>{{ __('Photos') }}</h2>
        <p class="small muted" style="margin:0">{{ __('Every photo gets the watermark automatically. Originals stay private.') }}</p>
        <input type="file" name="images[]" accept="image/*" multiple class="input">
        @if($p->exists && $p->images->count())<div class="gallery">@foreach($p->images as $img)<figure><img src="{{ $img->thumbUrl() }}" alt="{{ $img->alt }}"></figure>@endforeach</div>@endif
    </section>
    <section class="card stack">
        <h2>{{ __('Website and SEO') }}</h2>
        <div class="form-grid">
            <x-check name="is_public" :label="__('Show on public website')" :checked="$p->is_public"/>
            <x-check name="featured" :label="__('Featured on home page')" :checked="$p->featured"/>
            <x-check name="own_inventory" :label="__('Our own inventory (untick for other brokers\' stock)')" :checked="$p->own_inventory"/>
            <x-check name="seo_approved" :label="__('Description approved for website')" :checked="$p->seo_approved"/>
            <x-field name="seo_title" :label="__('SEO title')" :value="$p->seo_title" class="wide" :hint="__('Leave empty to fill automatically')"/>
            <x-field name="seo_description" type="textarea" :label="__('SEO description')" :value="$p->seo_description" class="wide" rows="2"/>
        </div>
    </section>
    <div class="form-actions"><a href="{{ $p->exists ? route('properties.show', $p) : route('properties.index') }}" class="btn">{{ __('Cancel') }}</a><button class="btn primary">{{ __('Save property') }}</button></div>
</form>
@endsection
