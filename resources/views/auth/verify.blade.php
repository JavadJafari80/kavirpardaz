@extends('theme.layouts.guest')

@section('title', 'تأیید آدرس ایمیل')

@section('guest_nav')
    <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به سایت
    </a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-envelope-open-text"></i></span>
                <h1>تأیید آدرس ایمیل</h1>
                <p>یک قدم تا فعال‌سازی کامل حساب کاربری شما باقی مانده است.</p>
            </div>

            @if (session('resent'))
                <div class="kpa-alert kpa-alert--success" role="alert">
                    <i class="fas fa-circle-check"></i>
                    <span>یک لینک تأیید جدید با موفقیت به آدرس ایمیل شما ارسال شد.</span>
                </div>
            @endif

            <div class="text-center text-[0.84rem] leading-8 mb-6" style="color: var(--kpa-muted);">
                <p class="m-0">پیش از ادامه کار، لطفاً صندوق ورودی (Inbox) یا پوشه Spam ایمیل خود را بررسی کنید و روی لینک تأیید کلیک کنید.</p>
                <p class="mt-3 mb-0 font-bold" style="color: var(--kpa-text);">ایمیلی دریافت نکرده‌اید؟</p>
            </div>

            <form method="POST" action="{{ route('verification.resend') }}">
                @csrf

                <button type="submit" class="kpa-btn kpa-btn--outline kpa-btn--block kpa-btn--lg">
                    <i class="fas fa-paper-plane"></i>
                    <span>درخواست ارسال مجدد لینک تأیید</span>
                </button>
            </form>

            <div class="kpa-auth-foot">
                حساب کاربری اشتباه است؟
                <a href="{{ route('register') }}">ثبت‌نام با ایمیل دیگر</a>
            </div>
        </div>

    </div>
@endsection
