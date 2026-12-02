@props([
    'lines' => 1,
    'size' => 'md', // sm | md | lg | xl | title
    'widths' => null,
])

@php
    $sizeClass = match ($size) {
        'sm' => 'kpa-sk-text--sm',
        'lg' => 'kpa-sk-text--lg',
        'xl' => 'kpa-sk-text--xl',
        'title' => 'kpa-sk-text--title',
        default => '',
    };

    $defaultWidths = [100, 92, 78, 64, 88];
    $widthList = $widths ?? array_slice($defaultWidths, 0, max(1, (int) $lines));
    if (! is_array($widthList)) {
        $widthList = [$widthList];
    }
@endphp

@if ((int) $lines <= 1)
    <x-public.skeleton.block
        {{ $attributes->class(['kpa-sk-text', $sizeClass]) }}
        :style="'width: '.(is_numeric($widthList[0] ?? 100) ? ($widthList[0].'%') : ($widthList[0] ?? '100%'))"
    />
@else
    <div {{ $attributes->class(['kpa-sk-lines']) }} aria-hidden="true">
        @foreach ($widthList as $w)
            <x-public.skeleton.block
                class="kpa-sk-text {{ $sizeClass }}"
                :style="'width: '.(is_numeric($w) ? ($w.'%') : $w)"
            />
        @endforeach
    </div>
@endif
