@props(['name', 'label', 'checked' => false, 'value' => 1])
<label class="field check"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked)) {{ $attributes }}> <span>{{ $label }}</span></label>
