@props([
    'count' => 8,
    'columns' => 4,
])

@php
    $gridClass = match ((int) $columns) {
        2 => 'kpa-sk-grid--2',
        3 => 'kpa-sk-grid--3',
        5 => 'kpa-sk-grid--5',
        default => 'kpa-sk-grid--4',
    };
@endphp

<div {{ $attributes->class(['kpa-sk-grid', $gridClass]) }} aria-hidden="true" aria-busy="true">
    @for ($i = 0; $i < (int) $count; $i++)
        <x-public.skeleton.product-card />
    @endfor
</div>
