@props(['label', 'value', 'note' => null, 'icon' => null, 'color' => 'var(--accent-bright)'])
<div class="card kpi">
    @if($icon)<span class="ico" style="background:{{ $color }}"><x-icon :name="$icon" :size="16" :stroke="2.2"/></span>@endif
    <div class="label">{{ $label }}</div>
    <div class="value">{{ $value }}</div>
    @if($note)<div class="note">{{ $note }}</div>@endif
</div>
