@props([
    'variant' => 'default', // default | square | hero | thumb | avatar
])

@php
    $variantClass = match ($variant) {
        'square' => 'kpa-sk-img--square',
        'hero' => 'kpa-sk-img--hero',
        'thumb' => 'kpa-sk-img--thumb',
        'avatar' => 'kpa-sk-img--avatar',
        default => '',
    };
@endphp

<x-public.skeleton.block
    {{ $attributes->class(['kpa-sk-img', $variantClass]) }}
    :lg="$variant !== 'thumb' && $variant !== 'avatar'"
    :xl="$variant === 'hero'"
    :circle="$variant === 'avatar'"
/>
