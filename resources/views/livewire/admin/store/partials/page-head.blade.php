@php
    $title = $title ?? '';
    $subtitle = $subtitle ?? null;
    $crumb = $crumb ?? $title;
@endphp

<nav class="kp-store-crumb" aria-label="مسیر">
    <a href="{{ route('store.dashboard') }}">سخت‌افزار</a>
    @if ($crumb !== '' && $crumb !== 'داشبورد')
        <span class="sep">/</span>
        <span class="current">{{ $crumb }}</span>
    @endif
</nav>
