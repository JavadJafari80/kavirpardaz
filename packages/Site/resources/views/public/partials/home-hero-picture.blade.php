{{-- تصویر Hero با محو کامل لبه‌ها (بدون مرز قاب) --}}
@php
    $desktop = ($variant ?? 'desktop') === 'desktop';
@endphp
<div
    class="kpa-hero-picture kpa-hero-photo{{ $desktop ? ' kpa-hero-photo--desktop' : ' kpa-hero-photo--mobile' }}"
>
    <img
        class="kpa-hero-photo__img"
        src="{{ asset('img/home/hero-workspace.webp') }}"
        alt="میز کار حسابداری با داشبورد مالی سپیدار و دشت"
        width="1280"
        height="720"
        decoding="async"
        @if ($desktop) fetchpriority="high" @else loading="lazy" @endif
    >
    <span class="kpa-hero-photo__veil" aria-hidden="true"></span>
</div>
