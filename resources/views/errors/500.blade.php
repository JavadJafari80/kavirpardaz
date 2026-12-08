@extends('errors.layout', [
    'code' => '500',
    'badge' => 'اختلال موقت',
    'title' => 'مشکلی در سرور رخ داده است',
    'description' => 'در حال حاضر امکان پردازش درخواست شما وجود ندارد. تیم فنی در حال بررسی مشکل است. لطفاً کمی بعد دوباره تلاش کنید.',
])

@section('illustration')
    <svg class="kpa-err__art" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی خطای سرور">
        <defs>
            <linearGradient id="e500-bg" x1="50" y1="40" x2="360" y2="280" gradientUnits="userSpaceOnUse">
                <stop stop-color="#EEF3F1"/>
                <stop offset="1" stop-color="#D9E8E1"/>
            </linearGradient>
            <linearGradient id="e500-panel" x1="140" y1="90" x2="300" y2="220" gradientUnits="userSpaceOnUse">
                <stop stop-color="#042530"/>
                <stop offset="1" stop-color="#004737"/>
            </linearGradient>
        </defs>
        <rect x="36" y="28" width="348" height="264" rx="28" fill="url(#e500-bg)" stroke="#004737" stroke-opacity="0.08"/>
        <g class="kpa-err-float">
            <rect x="126" y="108" width="168" height="112" rx="18" fill="url(#e500-panel)"/>
            <rect x="146" y="128" width="128" height="16" rx="8" fill="#076E57"/>
            <rect x="146" y="156" width="88" height="10" rx="5" fill="#F9C043" fill-opacity="0.85"/>
            <rect x="146" y="176" width="108" height="10" rx="5" fill="#fff" fill-opacity="0.18"/>
            <rect x="146" y="196" width="64" height="10" rx="5" fill="#B2D235" fill-opacity="0.75"/>
            <circle cx="262" cy="201" r="7" class="kpa-err-pulse" fill="#F9C043"/>
        </g>
        <g class="kpa-err-spin" style="transform-box: fill-box; transform-origin: center;">
            <circle cx="318" cy="92" r="22" stroke="#004737" stroke-width="3" fill="#fff"/>
            <path d="M318 78v8M318 98v8M304 92h8M324 92h8M308 82l6 6M322 96l6 6M308 102l6-6M322 88l6-6" stroke="#076E57" stroke-width="2.4" stroke-linecap="round"/>
        </g>
        <path class="kpa-err-pulse" d="M86 188l14 24h-28l14-24z" fill="#F9C043"/>
        <path d="M98 88h36M98 104h24" stroke="#004737" stroke-opacity="0.2" stroke-width="5" stroke-linecap="round"/>
        <path d="M210 236c40 0 72 8 72 18s-32 18-72 18-72-8-72-18 32-18 72-18z" fill="#004737" fill-opacity="0.08"/>
    </svg>
@endsection

@section('actions')
    <button type="button" class="kpa-err__btn kpa-err__btn--primary" onclick="window.location.reload()">
        <i class="fas fa-rotate-right" aria-hidden="true"></i>
        تلاش مجدد
    </button>
    <a href="{{ url('/') }}" class="kpa-err__btn kpa-err__btn--secondary">
        <i class="fas fa-house" aria-hidden="true"></i>
        بازگشت به صفحه اصلی
    </a>
@endsection
