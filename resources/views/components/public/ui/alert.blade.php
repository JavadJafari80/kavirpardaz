@props(['type' => 'info']) {{-- success | error | info --}}
<div {{ $attributes->merge(['class' => 'kpa-ui-alert kpa-ui-alert--'.$type, 'role' => 'status']) }}>
    {{ $slot }}
</div>
