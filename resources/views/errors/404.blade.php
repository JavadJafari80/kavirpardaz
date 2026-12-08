@extends('errors.layout', [
    'code' => '404',
    'badge' => 'صفحه پیدا نشد',
    'title' => 'صفحه‌ای که دنبالش هستید پیدا نشد!',
    'description' => 'ممکن است آدرس را اشتباه وارد کرده باشید یا این صفحه حذف/جابه‌جا شده باشد. از مسیرهای اصلی سایت ادامه دهید.',
])

@section('illustration')
    <svg class="kpa-err__art" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی صفحه پیدا نشد">
        <defs>
            <linearGradient id="e404-sky" x1="60" y1="20" x2="360" y2="280" gradientUnits="userSpaceOnUse">
                <stop stop-color="#EDFAF3"/>
                <stop offset="1" stop-color="#DCEFE4"/>
            </linearGradient>
            <linearGradient id="e404-gold" x1="180" y1="70" x2="280" y2="210" gradientUnits="userSpaceOnUse">
                <stop stop-color="#F9C043"/>
                <stop offset="1" stop-color="#93B029"/>
            </linearGradient>
        </defs>
        <rect x="36" y="28" width="348" height="264" rx="28" fill="url(#e404-sky)" stroke="#004737" stroke-opacity="0.08"/>
        <path class="kpa-err-float" d="M70 236c28-34 62-52 98-52s68 18 96 52" stroke="#004737" stroke-opacity="0.18" stroke-width="2" stroke-linecap="round"/>
        <path d="M92 236h236" stroke="#004737" stroke-opacity="0.12" stroke-width="2" stroke-linecap="round"/>
        <g class="kpa-err-float">
            <rect x="148" y="98" width="124" height="92" rx="16" fill="#fff" stroke="#004737" stroke-width="2.2"/>
            <path d="M168 128h84M168 148h64M168 168h48" stroke="#004737" stroke-opacity="0.25" stroke-width="6" stroke-linecap="round"/>
            <circle cx="248" cy="168" r="10" fill="url(#e404-gold)"/>
        </g>
        <g class="kpa-err-float" style="animation-delay:-1.4s">
            <circle cx="292" cy="86" r="34" fill="#fff" stroke="#004737" stroke-width="2.2"/>
            <path d="M292 68v22l14 10" stroke="#076E57" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="292" cy="86" r="4" fill="#F9C043"/>
        </g>
        <path class="kpa-err-pulse" d="M118 86l10 18h-20l10-18z" fill="#B2D235" fill-opacity="0.75"/>
        <circle class="kpa-err-pulse" cx="112" cy="184" r="7" fill="#F9C043" fill-opacity="0.7"/>
        <path d="M310 214c18 0 32 10 32 22s-14 22-32 22-32-10-32-22 14-22 32-22z" fill="#004737" fill-opacity="0.08"/>
        <path d="M310 208v28M298 222h24" stroke="#004737" stroke-width="2.4" stroke-linecap="round"/>
    </svg>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="kpa-err__btn kpa-err__btn--primary">
        <i class="fas fa-house" aria-hidden="true"></i>
        بازگشت به صفحه اصلی
    </a>
    <button type="button" class="kpa-err__btn kpa-err__btn--secondary" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '{{ url('/') }}'; }">
        <i class="fas fa-arrow-right" aria-hidden="true"></i>
        بازگشت به صفحه قبل
    </button>
@endsection
