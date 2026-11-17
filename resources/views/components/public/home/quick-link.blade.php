@props(['icon', 'label', 'sub', 'url', 'accent' => 'green'])

<a href="{{ $url }}" {{ $attributes->merge(['class' => 'kph-quick-item kph-accent-'.$accent]) }}>
    <span class="ico"><i class="{{ $icon }}"></i></span>
    <span class="lbl">{{ $label }}</span>
    <span class="sub">{{ $sub }}</span>
</a>
