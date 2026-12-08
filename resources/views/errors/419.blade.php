@extends('errors.layout', [
    'code' => '419',
    'badge' => 'نشست منقضی شده',
    'title' => 'نشست شما به پایان رسیده است',
    'description' => 'برای حفظ امنیت حساب کاربری، نشست شما منقضی شده است. لطفاً مجدداً وارد حساب خود شوید.',
])

@section('illustration')
    <svg class="kpa-err__art" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی پایان نشست">
        <defs>
            <linearGradient id="e419-bg" x1="70" y1="30" x2="350" y2="280" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FFF8E8"/>
                <stop offset="1" stop-color="#EDFAF3"/>
            </linearGradient>
            <linearGradient id="e419-gold" x1="160" y1="80" x2="280" y2="220" gradientUnits="userSpaceOnUse">
                <stop stop-color="#F9C043"/>
                <stop offset="1" stop-color="#E0A82A"/>
            </linearGradient>
        </defs>
        <rect x="36" y="28" width="348" height="264" rx="28" fill="url(#e419-bg)" stroke="#004737" stroke-opacity="0.08"/>
        <g class="kpa-err-float">
            <circle cx="210" cy="158" r="78" fill="#fff" stroke="#004737" stroke-width="2.4"/>
            <circle cx="210" cy="158" r="66" stroke="#076E57" stroke-opacity="0.18" stroke-width="8"/>
            <circle cx="210" cy="158" r="66" stroke="url(#e419-gold)" stroke-width="8" stroke-dasharray="120 300" stroke-linecap="round"/>
            <path d="M210 116v46l28 18" stroke="#004737" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="210" cy="158" r="6" fill="#F9C043"/>
        </g>
        <g class="kpa-err-pulse">
            <rect x="292" y="78" width="54" height="34" rx="10" fill="#004737"/>
            <path d="M304 95h30" stroke="#F9C043" stroke-width="3" stroke-linecap="round"/>
        </g>
        <path d="M88 214c0-20 16-36 36-36h18v72h-18c-20 0-36-16-36-36z" fill="#076E57" fill-opacity="0.12" stroke="#004737" stroke-width="2"/>
        <path d="M118 190v36" stroke="#004737" stroke-width="3" stroke-linecap="round"/>
        <circle cx="118" cy="208" r="4" fill="#F9C043"/>
    </svg>
@endsection

@section('actions')
    <a href="{{ route('login') }}" class="kpa-err__btn kpa-err__btn--gold">
        <i class="fas fa-right-to-bracket" aria-hidden="true"></i>
        ورود مجدد
    </a>
    <button type="button" class="kpa-err__btn kpa-err__btn--secondary" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '{{ url('/') }}'; }">
        <i class="fas fa-arrow-right" aria-hidden="true"></i>
        بازگشت به صفحه قبل
    </button>
@endsection
