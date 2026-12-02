@props([
    'size' => 'md', // sm | md | lg
    'block' => false,
])

@php
    $sizeClass = match ($size) {
        'sm' => 'kpa-sk-btn--sm',
        'lg' => 'kpa-sk-btn--lg',
        default => '',
    };
@endphp

<x-public.skeleton.block
    {{ $attributes->class(['kpa-sk-btn', $sizeClass, $block ? 'kpa-sk-btn--block' : '']) }}
/>
