@extends('theme.layouts.guest')

@section('title', 'تأیید رمز عبور')

@section('guest_nav')
    <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به سایت
    </a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-user-shield"></i></span>
                <h1>تأیید رمز عبور</h1>
                <p>برای ادامه، رمز عبور خود را وارد کنید.</p>
            </div>

            @error('password')
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf

                <div class="kpa-field">
                    <label class="kpa-label" for="password">رمز عبور</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-lock kpa-input-icon"></i>
                        <input id="password" type="password" name="password" required
                               autofocus placeholder="••••••••"
                               class="kpa-input @error('password') is-invalid @enderror">
                    </div>
                </div>

                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--block kpa-btn--lg">
                    <span>تأیید</span>
                    <i class="fas fa-arrow-left"></i>
                </button>

                @if (Route::has('password.request'))
                    <div class="kpa-auth-foot">
                        <a href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
                    </div>
                @endif
            </form>
        </div>

    </div>
@endsection
