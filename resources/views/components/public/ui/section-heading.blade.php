@props([
    'eyebrow' => null,
    'title',
    'lead' => null,
])
<div {{ $attributes->merge(['class' => 'kpa-ui-heading']) }}>
    @if ($eyebrow)
        <span class="kpa-ui-heading__eyebrow">{{ $eyebrow }}</span>
    @endif
    <h2>{{ $title }}</h2>
    @if ($lead)
        <p>{{ $lead }}</p>
    @endif
</div>
