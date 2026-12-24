@php
    $crumb = $crumb ?? ($title ?? '');
@endphp

<nav class="kp-store-crumb" aria-label="مسیر">
    <a href="{{ route('nfc.admin.dashboard') }}">کارت‌های هوشمند NFC</a>
    @if ($crumb !== '' && $crumb !== 'داشبورد')
        <span class="sep">/</span>
        <span class="current">{{ $crumb }}</span>
    @endif
</nav>
