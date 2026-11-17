@extends('theme.layouts.guest')

@section('title', 'بازنشانی رمز عبور')

@section('guest_nav')
    <a href="{{ route('login') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به ورود
    </a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-key"></i></span>
                <h1>بازنشانی رمز عبور</h1>
                <p>لینک بازنشانی رمز عبور به ایمیل شما ارسال می‌شود.</p>
            </div>

            @if (session('status'))
                <div class="kpa-alert kpa-alert--success" role="alert">
                    <i class="fas fa-circle-check"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @error('email')
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="kpa-field">
                    <label class="kpa-label" for="email">آدرس ایمیل</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-envelope kpa-input-icon"></i>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               required autofocus placeholder="example@mail.com"
                               class="kpa-input @error('email') is-invalid @enderror">
                    </div>
                </div>

                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--block kpa-btn--lg">
                    <span>ارسال لینک بازنشانی</span>
                    <i class="fas fa-arrow-left"></i>
                </button>

                <div class="kpa-auth-foot">
                    <a href="{{ route('login') }}">بازگشت به صفحه ورود</a>
                </div>
            </form>
        </div>

    </div>
@endsection
