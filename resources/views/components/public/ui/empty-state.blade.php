@props([
    'title' => 'موردی یافت نشد',
    'lead' => null,
    'icon' => 'fas fa-inbox',
])
<div {{ $attributes->merge(['class' => 'kpa-ui-empty']) }}>
    <div class="kpa-ui-empty__icon" aria-hidden="true"><i class="{{ $icon }}"></i></div>
    <h3>{{ $title }}</h3>
    @if ($lead)
        <p>{{ $lead }}</p>
    @endif
    {{ $slot }}
</div>
