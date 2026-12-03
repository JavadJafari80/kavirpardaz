@php
    $desktop = ($variant ?? 'desktop') === 'desktop';
    $width = $desktop ? 1024 : 640;
    $height = $desktop ? 384 : 240;
@endphp
<picture class="kpa-hero-picture">
    @if ($desktop)
        <source media="(min-width: 768px)" type="image/avif" srcset="{{ asset('img/home/hero-desktop.avif') }}">
        <source media="(min-width: 768px)" type="image/webp" srcset="{{ asset('img/home/hero-desktop.webp') }}">
    @else
        <source media="(max-width: 767.98px)" type="image/avif" srcset="{{ asset('img/home/hero-mobile.avif') }}">
        <source media="(max-width: 767.98px)" type="image/webp" srcset="{{ asset('img/home/hero-mobile.webp') }}">
    @endif
    <img
        class="kpa-hero-picture__img"
        src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=="
        alt="ارگ تاریخی در کنار نرم‌افزار و تجهیزات فروشگاهی کویر پرداز ارگ"
        width="{{ $width }}"
        height="{{ $height }}"
        decoding="async"
        fetchpriority="high"
    >
</picture>
