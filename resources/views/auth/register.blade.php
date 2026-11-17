@extends('theme.layouts.guest')

@section('title', 'ثبت‌نام و ایجاد حساب کاربری')

@section('guest_nav')
    <a href="{{ route('login') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">ورود به حساب</a>
@endsection

@section('content')

    <div class="kpa-auth-shell">

        <div class="kpa-auth-card">
            <div class="kpa-auth-head">
                <span class="kpa-auth-icon"><i class="fas fa-user-plus"></i></span>
                <h1>ایجاد حساب کاربری</h1>
                <p>برای عضویت در سایت، اطلاعات زیر را تکمیل کنید.</p>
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

            <div class="kpa-or-divider"><span>یا ثبت‌نام با ایمیل</span></div>

            @if (session('error'))
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="kpa-alert kpa-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation"></i>
                    <ul class="m-0 pr-4 list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="kpa-field">
                    <label class="kpa-label" for="name">نام و نام خانوادگی</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-user kpa-input-icon"></i>
                        <input id="name"
                               type="text"
                               name="name"
                               value="{{ old('name') }}"
                               required
                               autofocus
                               placeholder="نام و نام خانوادگی شما"
                               class="kpa-input @error('name') is-invalid @enderror">
                    </div>
                    @error('name') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                </div>

                <div class="kpa-field">
                    <label class="kpa-label" for="email">آدرس ایمیل</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-envelope kpa-input-icon"></i>
                        <input id="email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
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
                               placeholder="حداقل ۸ کاراکتر"
                               class="kpa-input @error('password') is-invalid @enderror">
                        <button type="button" class="kpa-input-action" id="togglePassword" aria-label="نمایش یا مخفی کردن رمز عبور">
                            <i class="fas fa-eye" id="passwordEyeIcon"></i>
                        </button>
                    </div>
                    @error('password') <div class="kpa-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div> @enderror
                </div>

                <div class="kpa-field">
                    <label class="kpa-label" for="password-confirm">تأیید رمز عبور</label>
                    <div class="kpa-input-wrap">
                        <i class="fas fa-lock kpa-input-icon"></i>
                        <input id="password-confirm"
                               type="password"
                               name="password_confirmation"
                               required
                               placeholder="تکرار رمز عبور وارد شده"
                               class="kpa-input">
                        <button type="button" class="kpa-input-action" id="toggleConfirmPassword" aria-label="نمایش یا مخفی کردن تأیید رمز عبور">
                            <i class="fas fa-eye" id="confirmPasswordEyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-5">
                    <label class="kpa-check">
                        <input type="checkbox" id="agree" name="agree" required>
                        <span>
                            با <a href="#" class="font-bold">شرایط خدمات</a> و قوانین سایت موافقم.
                        </span>
                    </label>
                </div>

                <button type="submit" class="kpa-btn kpa-btn--primary kpa-btn--block kpa-btn--lg">
                    <span>ایجاد حساب کاربری</span>
                    <i class="fas fa-arrow-left"></i>
                </button>

                <div class="kpa-auth-foot">
                    از قبل حساب کاربری دارید؟
                    <a href="{{ route('login') }}">وارد شوید</a>
                </div>
            </form>
        </div>

    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // چشم فیلد رمز عبور
                var togglePassword = document.querySelector('#togglePassword');
                var passwordInput = document.querySelector('#password');
                var eyeIcon = document.querySelector('#passwordEyeIcon');

                togglePassword.addEventListener('click', function () {
                    var type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    if (type === 'text') {
                        eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
                    } else {
                        eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
                    }
                });

                // چشم فیلد تأیید رمز عبور
                var toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
                var confirmPasswordInput = document.querySelector('#password-confirm');
                var confirmEyeIcon = document.querySelector('#confirmPasswordEyeIcon');

                toggleConfirmPassword.addEventListener('click', function () {
                    var type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    confirmPasswordInput.setAttribute('type', type);
                    if (type === 'text') {
                        confirmEyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
                    } else {
                        confirmEyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
                    }
                });
            });
        </script>
    @endpush
@endsection
