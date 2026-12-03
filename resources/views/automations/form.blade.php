@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $rule->exists ? route('automations.update', $rule) : route('automations.store') }}" class="card stack" style="max-width:900px">
    @csrf @if($rule->exists) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="name" :label="__('Rule name')" :value="$rule->name" required/>
        <x-field name="trigger" :label="__('When')" :value="$rule->trigger" :options="collect(\App\Models\AutomationRule::TRIGGERS)->map(fn($t) => __($t))"/>
        <x-check name="active" :label="__('Rule is on')" :checked="$rule->active"/>
    </div>
    <h2>{{ __('Only if (optional)') }}</h2>
    <p class="xs muted" style="margin:0">{{ __('For "not contacted" rules, add a condition with field "days" and the number of days.') }}</p>
    @php $conds = array_pad($rule->conditions ?? [], 2, []); @endphp
    @foreach($conds as $i => $c)
        <div class="grid g3">
            <x-field :name="'conditions['.$i.'][field]'" :label="__('Field')" :value="$c['field'] ?? ''" :options="['' => '—', 'days' => __('days (not contacted for)'), 'source' => __('Source'), 'stage' => __('Stage'), 'temperature' => __('Temperature'), 'property_type' => __('Property type'), 'preferred_sectors' => __('Preferred sectors'), 'budget_max' => __('Budget up to')]"/>
            <x-field :name="'conditions['.$i.'][op]'" :label="__('Is')" :value="$c['op'] ?? 'is'" :options="['is' => __('is'), 'not' => __('is not'), 'contains' => __('contains'), 'gte' => __('at least'), 'lte' => __('at most')]"/>
            <x-field :name="'conditions['.$i.'][value]'" :label="__('Value')" :value="$c['value'] ?? ''"/>
        </div>
    @endforeach
    <h2>{{ __('Then') }}</h2>
    @php $acts = array_pad($rule->actions ?? [], 4, []); @endphp
    @foreach($acts as $i => $a)
        <div class="grid g4" style="align-items:end">
            <x-field :name="'actions['.$i.'][type]'" :label="__('Step :n', ['n' => $i + 1])" :value="$a['type'] ?? ''" :options="collect(\App\Models\AutomationRule::ACTIONS)->map(fn($t) => __($t))" :empty="$i === 0 ? null : '—'"/>
            <x-field :name="'actions['.$i.'][template_id]'" :label="__('WhatsApp template')" :value="$a['template_id'] ?? ''" :options="$templates->mapWithKeys(fn($t) => [$t->id => \Illuminate\Support\Str::headline($t->name)])" empty="—"/>
            <x-field :name="'actions['.$i.'][in_hours]'" type="number" :label="__('Task due in (hours)')" :value="$a['in_hours'] ?? ''"/>
            <x-field :name="'actions['.$i.'][message]'" :label="__('Message / value')" :value="$a['message'] ?? ($a['value'] ?? '')"/>
        </div>
    @endforeach
    <div class="form-actions">
        @if($rule->exists)<button form="del" class="btn ghost" data-confirm="{{ __('Delete this rule?') }}">{{ __('Delete') }}</button>@endif
        <a href="{{ route('automations.index') }}" class="btn">{{ __('Cancel') }}</a><button class="btn primary">{{ __('Save rule') }}</button>
    </div>
</form>
@if($rule->exists)<form id="del" method="POST" action="{{ route('automations.destroy', $rule) }}">@csrf @method('DELETE')</form>@endif
@endsection
