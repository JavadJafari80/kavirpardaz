@extends('theme.layouts.guest')

@section('title', '404 | صفحه یافت نشد')

@section('guest_nav')
    <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به سایت
    </a>
@endsection

@section('content')
    <div class="kpa-error-wrap">
        <div class="kpa-error-card">
            <span class="kpa-error-icon"><i class="fas fa-compass"></i></span>
            <div class="kpa-error-code">404</div>
            <h2>صفحه یافت نشد</h2>
            <p>
                صفحه‌ای که به دنبال آن هستید وجود ندارد یا جابه‌جا شده است.
                از منوی بالا می‌توانید مسیر خود را ادامه دهید.
            </p>
            <div class="kpa-error-actions">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="kpa-btn kpa-btn--ghost">
                            <i class="fas fa-gauge-high"></i> داشبورد
                        </a>
                    @endif
                @endauth
                <a href="{{ route('home') }}" class="kpa-btn kpa-btn--primary">
                    <i class="fas fa-house"></i> صفحه اصلی
                </a>
            </div>
        </div>
    </div>
@endsection
