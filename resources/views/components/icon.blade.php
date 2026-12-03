@props(['name', 'size' => 20, 'stroke' => 1.8])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}><path d="{{ \App\Support\Menu::ICONS[$name] ?? '' }}"/></svg>
