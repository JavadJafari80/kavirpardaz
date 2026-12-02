@props([
    'class' => '',
    'style' => null,
    'circle' => false,
    'pill' => false,
    'lg' => false,
    'xl' => false,
    'soft' => false,
    'mid' => false,
])

@php
    $mods = collect([
        $circle ? 'kpa-sk--circle' : null,
        $pill ? 'kpa-sk--pill' : null,
        $lg ? 'kpa-sk--lg' : null,
        $xl ? 'kpa-sk--xl' : null,
        $soft ? 'kpa-sk--soft' : null,
        $mid ? 'kpa-sk--mid' : null,
    ])->filter()->implode(' ');
@endphp

<span
    {{ $attributes->class(['kpa-sk', $mods, $class]) }}
    @if($style) style="{{ $style }}" @endif
    aria-hidden="true"
></span>
