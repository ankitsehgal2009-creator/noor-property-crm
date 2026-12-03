<form method="POST" action="{{ route('public.enquiry') }}" class="stack">@csrf
    @if($property)<input type="hidden" name="property_id" value="{{ $property->id }}">@endif
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <div class="grid g2">
        <x-field name="name" :label="__('Your name')" required autocomplete="name"/>
        <x-field name="phone" type="tel" :label="__('Mobile number')" required autocomplete="tel" inputmode="tel"/>
    </div>
    <x-field name="message" type="textarea" :label="__('Message (optional)')" rows="2" :placeholder="$property ? __('I am interested in this property.') : __('e.g. 200 sq yd plot in Sector 5, budget 80 lakh')"/>
    <label class="field check"><input type="checkbox" name="want_visit" value="1"> <span>{{ __('I want a site visit') }}</span></label>
    <label class="field check"><input type="checkbox" name="consent" value="1" checked> <span class="small">{{ __('I agree to be contacted on WhatsApp and phone about properties.') }}</span></label>
    <button class="btn primary">{{ __('Request a call back') }}</button>
</form>
