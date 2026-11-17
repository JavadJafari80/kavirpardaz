@extends('theme.layouts.guest')

@section('title', 'تنظیم رمز عبور جدید')

@section('guest_nav')
    <a href="{{ route('login') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به ورود
    </a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-shield-halved"></i></span>
                <h1>تنظیم رمز عبور جدید</h1>
                <p>رمز عبور جدید خود را وارد کنید.</p>
            </div>

            @error('email')
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror
            @error('password')
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="kpa-field">
                    <label class="kpa-label" for="email">آدرس ایمیل</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-envelope kpa-input-icon"></i>
                        <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}"
                               required autofocus placeholder="example@mail.com"
                               class="kpa-input @error('email') is-invalid @enderror">
                    </div>
                </div>

                <div class="kpa-field">
                    <label class="kpa-label" for="password">رمز عبور جدید</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-lock kpa-input-icon"></i>
                        <input id="password" type="password" name="password" required
                               placeholder="حداقل ۸ کاراکتر"
                               class="kpa-input @error('password') is-invalid @enderror">
                    </div>
                </div>

                <div class="kpa-field">
                    <label class="kpa-label" for="password-confirm">تکرار رمز عبور</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-lock kpa-input-icon"></i>
                        <input id="password-confirm" type="password" name="password_confirmation"
                               required placeholder="تکرار رمز عبور" class="kpa-input">
                    </div>
                </div>

                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--block kpa-btn--lg">
                    <span>بازنشانی رمز عبور</span>
                    <i class="fas fa-arrow-left"></i>
                </button>
            </form>
        </div>

    </div>
@endsection
