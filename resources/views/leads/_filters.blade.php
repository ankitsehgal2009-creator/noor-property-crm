<form class="row" method="GET" action="{{ route('leads.index') }}">
    <input type="hidden" name="view" value="{{ $view }}">
    <input class="input" style="max-width:220px" name="q" value="{{ request('q') }}" placeholder="{{ __('Name or phone') }}" aria-label="{{ __('Search') }}">
    <select class="input" style="max-width:160px" name="source" data-autosubmit aria-label="{{ __('Source') }}"><option value="">{{ __('All sources') }}</option>@foreach(\App\Models\Lead::SOURCES as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ __($s) }}</option>@endforeach</select>
    <select class="input" style="max-width:140px" name="temperature" data-autosubmit aria-label="{{ __('Temperature') }}"><option value="">{{ __('Hot, warm, cold') }}</option>@foreach(\App\Models\Lead::TEMPS as $s)<option value="{{ $s }}" @selected(request('temperature') === $s)>{{ __(ucfirst($s)) }}</option>@endforeach</select>
    @if(auth()->user()->isOwner())
        <select class="input" style="max-width:170px" name="assigned" data-autosubmit aria-label="{{ __('Staff') }}"><option value="">{{ __('All staff') }}</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected(request('assigned') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    @endif
    <button class="btn sm">{{ __('Filter') }}</button>
</form>
