@extends('errors.layout', [
    'code' => '403',
    'badge' => 'دسترسی محدود',
    'title' => 'اجازه دسترسی به این صفحه را ندارید',
    'description' => 'متأسفانه مجوز لازم برای مشاهده این بخش را ندارید. اگر فکر می‌کنید این پیام اشتباه است، با حساب مناسب وارد شوید یا با پشتیبانی تماس بگیرید.',
])

@section('illustration')
    <svg class="kpa-err__art" viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی عدم دسترسی">
        <defs>
            <linearGradient id="e403-panel" x1="80" y1="40" x2="340" y2="280" gradientUnits="userSpaceOnUse">
                <stop stop-color="#EDFAF3"/>
                <stop offset="1" stop-color="#D5EBE2"/>
            </linearGradient>
            <linearGradient id="e403-lock" x1="180" y1="90" x2="260" y2="210" gradientUnits="userSpaceOnUse">
                <stop stop-color="#004737"/>
                <stop offset="1" stop-color="#076E57"/>
            </linearGradient>
        </defs>
        <rect x="36" y="28" width="348" height="264" rx="28" fill="url(#e403-panel)" stroke="#004737" stroke-opacity="0.08"/>
        <circle class="kpa-err-pulse" cx="318" cy="86" r="18" stroke="#F9C043" stroke-width="2" fill="none"/>
        <circle class="kpa-err-pulse" cx="102" cy="214" r="10" fill="#B2D235" fill-opacity="0.55"/>
        <g class="kpa-err-float">
            <rect x="146" y="132" width="128" height="96" rx="18" fill="url(#e403-lock)"/>
            <path d="M176 132v-18a34 34 0 0 1 68 0v18" stroke="#004737" stroke-width="10" stroke-linecap="round"/>
            <path d="M176 132v-18a34 34 0 0 1 68 0v18" stroke="#F9C043" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="210" cy="176" r="12" fill="#F9C043"/>
            <path d="M210 176v22" stroke="#042530" stroke-width="4" stroke-linecap="round"/>
        </g>
        <path d="M96 96h48M96 112h32" stroke="#004737" stroke-opacity="0.2" stroke-width="5" stroke-linecap="round"/>
        <path d="M300 210h40M312 226h28" stroke="#004737" stroke-opacity="0.18" stroke-width="5" stroke-linecap="round"/>
        <rect x="292" y="132" width="44" height="28" rx="8" fill="#fff" stroke="#076E57" stroke-width="2"/>
        <path d="M304 146h20" stroke="#F9C043" stroke-width="3" stroke-linecap="round"/>
    </svg>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="kpa-err__btn kpa-err__btn--primary">
        <i class="fas fa-house" aria-hidden="true"></i>
        بازگشت به صفحه اصلی
    </a>
    @guest
        <a href="{{ route('login') }}" class="kpa-err__btn kpa-err__btn--secondary">
            <i class="fas fa-right-to-bracket" aria-hidden="true"></i>
            ورود به حساب کاربری
        </a>
    @else
        <a href="{{ route('account.dashboard') }}" class="kpa-err__btn kpa-err__btn--secondary">
            <i class="fas fa-user" aria-hidden="true"></i>
            رفتن به پنل کاربری
        </a>
    @endguest
@endsection
