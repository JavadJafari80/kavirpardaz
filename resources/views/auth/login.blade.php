@extends('theme.layouts.guest')

@section('title', 'ورود به حساب کاربری')

@section('guest_nav')
    <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به سایت
    </a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-right-to-bracket"></i></span>
                <h1>ورود به حساب کاربری</h1>
                <p>برای دسترسی به خدمات سایت، اطلاعات حساب خود را وارد کنید.</p>
            </div>

            <div class="kpa-social-row">
                <a href="{{ url('auth/google') }}" class="kpa-social-btn">
                    <i class="fab fa-google" style="color: #EA4335;"></i>
                    <span>گوگل</span>
                </a>
                <a href="{{ url('auth/github') }}" class="kpa-social-btn">
                    <i class="fab fa-github"></i>
                    <span>گیت‌هاب</span>
                </a>
            </div>

            <div class="kpa-or-divider"><span>یا ورود با ایمیل</span></div>

            @if (session('error'))
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->has('email') || $errors->has('password'))
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>ایمیل یا رمز عبور وارد شده اشتباه است.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="kpa-field">
                    <label class="kpa-label" for="email">آدرس ایمیل</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-envelope kpa-input-icon"></i>
                        <input id="email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               placeholder="example@mail.com"
                               class="kpa-input @error('email') is-invalid @enderror">
                    </div>
                    @error('email') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                </div>

                <div class="kpa-field">
                    <label class="kpa-label" for="password">رمز عبور</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-lock kpa-input-icon"></i>
                        <input id="password"
                               type="password"
                               name="password"
                               required
                               placeholder="••••••••"
                               class="kpa-input @error('password') is-invalid @enderror">
                        <button type="button" class="kpa-input-action" id="togglePassword" aria-label="نمایش یا مخفی کردن رمز عبور">
                            <i class="fas fa-eye" id="passwordEyeIcon"></i>
                        </button>
                    </div>
                    @error('password') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                </div>

                <div class="flex items-center justify-between gap-3 flex-wrap mb-5">
                    <label class="kpa-check">
                        <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span>مرا به خاطر بسپار</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="kpa-link text-xs">رمز عبور را فراموش کرده‌اید؟</a>
                    @endif
                </div>

                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--block kpa-btn--lg">
                    <span>ورود به حساب</span>
                    <i class="fas fa-arrow-left"></i>
                </button>

                <div class="kpa-auth-foot">
                    حساب کاربری ندارید؟
                    <a href="{{ route('register') }}">ثبت‌نام کنید</a>
                </div>
            </form>
        </div>

    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var togglePassword = document.querySelector('#togglePassword');
                var passwordInput = document.querySelector('#password');
                var eyeIcon = document.querySelector('#passwordEyeIcon');

                togglePassword.addEventListener('click', function () {
                    var type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);

                    if (type === 'text') {
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                    } else {
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                    }
                });
            });
        </script>
    @endpush
@endsection
