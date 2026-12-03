@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null, 'required' => false, 'class' => '', 'placeholder' => null, 'step' => null, 'rows' => 3, 'empty' => null])
@php $id = 'f_'.str_replace(['[', ']', '.'], '_', $name); $val = old(str_replace(['[', ']'], ['.', ''], $name), $value); @endphp
<label class="field {{ $class }}" for="{{ $id }}">
    <span>{{ $label }}@if($required) <span aria-hidden="true">*</span>@endif</span>
    @if($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" @if($required) required @endif {{ $attributes }}>
            @if($empty !== null)<option value="">{{ $empty }}</option>@endif
            @foreach($options as $k => $v)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" @if($required) required @endif {{ $attributes }}>{{ $val }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" placeholder="{{ $placeholder }}" @if($step) step="{{ $step }}" @endif @if($required) required @endif {{ $attributes }}>
    @endif
    @if($hint)<span class="hint">{{ $hint }}</span>@endif
    @error(str_replace(['[', ']'], ['.', ''], $name))<span class="error">{{ $message }}</span>@enderror
</label>
