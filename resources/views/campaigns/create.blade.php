@extends('layouts.app')
@section('content')
<form method="POST" action="{{ route('campaigns.store') }}" class="cols">@csrf
    <input type="hidden" name="channel" value="{{ $channel }}">
    <div class="col-main">
        <section class="card stack">
            <div class="form-grid">
                <x-field name="name" :label="__('Campaign name')" :value="$property ? \Illuminate\Support\Str::limit($property->title, 40).' – '.now()->format('M') : ''" required/>
                <x-field name="property_id" :label="__('Property')" :value="$property?->id" :options="$properties->mapWithKeys(fn($p) => [$p->id => $p->code.' · '.$p->title])" :empty="__('No specific property')"/>
            </div>
            @if($channel === 'meta_ads')
                <div class="form-grid">
                    <x-field name="objective" :label="__('Ad type')" value="lead_ads" :options="['lead_ads' => __('Lead form (Instagram / Facebook)'), 'click_to_whatsapp' => __('Click to WhatsApp'), 'traffic' => __('Visit property page')]"/>
                    <x-field name="daily_budget" type="number" :label="__('Daily budget (₹)')" value="500" :hint="__('Admin limit: :c per day', ['c' => \App\Support\Money::inr($cap)])" required/>
                    <x-field name="radius_km" type="number" :label="__('Show within (km) of the business')" value="25" :hint="__('Housing ads need at least 17 km')"/>
                    <x-field name="starts_at" type="datetime-local" :label="__('Start')"/>
                    <x-field name="ends_at" type="datetime-local" :label="__('End')"/>
                </div>
                <div class="form-grid">
                    <x-field name="headline" :label="__('Headline')" class="wide" maxlength="80"/>
                    <x-field name="text" type="textarea" :label="__('Ad text')" class="wide" rows="4"/>
                </div>
                @if(\App\Support\Feature::on('ai'))
                <div class="row"><button type="button" class="btn sm" id="ai-copy" data-lang="en"><x-icon name="assistant" :size="14"/>{{ __('Write with AI') }}</button><button type="button" class="btn sm" data-lang="hi" id="ai-copy-hi">हिन्दी</button><button type="button" class="btn sm" data-lang="hinglish" id="ai-copy-hg">Hinglish</button><span class="xs muted" id="ai-status"></span></div>
                @endif
                <p class="xs muted" style="margin:0">{{ __('Real estate ads are declared as "Housing" to Meta, which limits age, gender and pin-code targeting. Avoid words like "guaranteed returns".') }}</p>
            @else
                <div class="form-grid">
                    <x-field name="template_id" :label="__('Approved template')" :options="$templates->mapWithKeys(fn($t) => [$t->id => \Illuminate\Support\Str::headline($t->name).' ('.strtoupper($t->language).') · '.__($t->meta_status)])" required/>
                    <x-field name="segment_type" :label="__('Buyers wanting')" :options="collect(\App\Models\Property::TYPES)->mapWithKeys(fn($t) => [$t => __($t)])" :empty="__('Any type')"/>
                    <x-field name="segment_stage" :label="__('Lead stage')" :options="collect(\App\Models\Lead::STAGES)->mapWithKeys(fn($s) => [$s => __($s)])" :empty="__('All open leads')"/>
                    <x-field name="segment_sector" :label="__('Preferred sector contains')"/>
                    <x-field name="segment_budget" type="number" :label="__('Budget at least (₹)')"/>
                </div>
                <p class="xs muted" style="margin:0">{{ __('Only leads who agreed to WhatsApp messages are included. Customers can reply STOP to opt out.') }}</p>
            @endif
        </section>
    </div>
    <div class="col-side">
        @if($channel === 'meta_ads')
        <section class="card">
            <h2 style="margin-bottom:10px">{{ __('Preview') }}</h2>
            <div style="border:1px solid var(--border);border-radius:14px;overflow:hidden;background:#fff;color:#1E1B18">
                <div style="padding:10px;display:flex;gap:8px;align-items:center"><span class="avatar sm">{{ mb_substr(\App\Models\Setting::get('business_name', 'N'), 0, 1) }}</span><div><b class="small">{{ \App\Models\Setting::get('business_name', 'NOOR Property') }}</b><div class="xs" style="color:#666">{{ __('Sponsored') }}</div></div></div>
                <div style="aspect-ratio:1/1;background:linear-gradient(150deg,#E9D9C6,#BFA58A)">@if($property?->coverUrl())<img src="{{ $property->coverUrl() }}" alt="" style="width:100%;height:100%;object-fit:cover">@endif</div>
                <div style="padding:10px"><b class="small" id="pv-head">{{ __('Your headline') }}</b><div class="xs" id="pv-text" style="color:#444;white-space:pre-line">{{ __('Your ad text') }}</div></div>
            </div>
        </section>
        @endif
        <button class="btn primary block">{{ __('Save campaign') }}</button>
        <p class="xs muted">{{ auth()->user()->isOwner() ? __('You can review and launch it on the next screen.') : __('The owner approves before anything runs.') }}</p>
    </div>
</form>
@push('scripts')
<script>
const h = document.querySelector('[name=headline]'), t = document.querySelector('[name=text]');
const sync = () => { if (h) document.getElementById('pv-head').textContent = h.value || '…'; if (t) document.getElementById('pv-text').textContent = t.value || '…'; };
h?.addEventListener('input', sync); t?.addEventListener('input', sync);
document.querySelectorAll('#ai-copy,#ai-copy-hi,#ai-copy-hg').forEach(b => b.addEventListener('click', async () => {
    const pid = document.querySelector('[name=property_id]').value, st = document.getElementById('ai-status');
    if (!pid) { st.textContent = @json(__('Choose a property first.')); return; }
    st.textContent = '…';
    const r = await fetch(@json(route('campaigns.aicopy')), {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json'}, body: JSON.stringify({property_id: pid, lang: b.dataset.lang})}).then(r => r.json()).catch(() => ({ok: false}));
    if (r.ok) { h.value = r.headline || ''; t.value = r.text || ''; sync(); st.textContent = ''; } else st.textContent = r.error || 'Error';
}));
</script>
@endpush
@endsection
