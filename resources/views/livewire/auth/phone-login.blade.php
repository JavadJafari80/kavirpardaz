<div class="kpa-auth-box" @if($step === 'otp' && $resendIn > 0) wire:poll.1s="tick" @endif>
    <h1 class="kpa-auth-box__title">
        {{ $step === 'otp' ? 'تأیید شماره موبایل' : 'ورود به حساب کاربری' }}
    </h1>
    <p class="kpa-auth-box__sub">
        @if($step === 'phone')
            برای ورود، شماره موبایل خود را وارد کنید.
        @else
            کد تأیید به شماره
            <strong dir="ltr">{{ $phone }}</strong>
            پیامک شد.
        @endif
    </p>

    @if (session('error'))
        <div class="kpa-auth-alert" role="alert">{{ session('error') }}</div>
    @endif

    @if($step === 'phone')
        <form wire:submit="sendCode">
            <div class="kpa-field">
                <label class="kpa-label" for="login-phone">شماره موبایل</label>
                <input id="login-phone"
                       type="tel"
                       inputmode="numeric"
                       autocomplete="tel"
                       wire:model="phone"
                       placeholder="۰۹۱۲۱۲۳۴۵۶۷"
                       dir="ltr"
                       autofocus
                       class="kpa-input @error('phone') is-invalid @enderror">
                @error('phone') <div class="kpa-error">{{ $message }}</div> @enderror
            </div>

            <label class="kpa-auth-check">
                <input type="checkbox" wire:model="remember">
                <span>مرا به خاطر بسپار</span>
            </label>

            <button type="submit" class="kpa-btn" wire:loading.attr="disabled" wire:target="sendCode">
                <span wire:loading.remove wire:target="sendCode">ورود</span>
                <span wire:loading wire:target="sendCode">در حال ارسال کد…</span>
            </button>
        </form>
    @else
        <form wire:submit="verify">
            <div class="kpa-field">
                <label class="kpa-label" for="login-otp">کد تأیید</label>
                <input id="login-otp"
                       type="text"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       maxlength="6"
                       wire:model="otp"
                       placeholder="------"
                       dir="ltr"
                       autofocus
                       class="kpa-input kpa-input--otp @error('otp') is-invalid @enderror">
                @error('otp') <div class="kpa-error">{{ $message }}</div> @enderror
            </div>

            @if($devOtpHint)
                <div class="kpa-auth-alert kpa-auth-alert--warn" role="status">
                    حالت توسعه لوکال — کد تأیید:
                    <strong dir="ltr">{{ $devOtpHint }}</strong>
                </div>
            @endif

            <button type="submit" class="kpa-btn" wire:loading.attr="disabled" wire:target="verify">
                <span wire:loading.remove wire:target="verify">تأیید و ورود</span>
                <span wire:loading wire:target="verify">در حال بررسی…</span>
            </button>

            <div class="kpa-auth-box__meta">
                <button type="button" wire:click="backToPhone">ویرایش شماره</button>
                <span>·</span>
                @if($resendIn > 0)
                    <span>{{ $resendIn }} ثانیه تا ارسال مجدد</span>
                @else
                    <button type="button" wire:click="resend">ارسال مجدد کد</button>
                @endif
            </div>
        </form>
    @endif

    <p class="kpa-auth-box__legal">
        ورود شما به معنای پذیرش
        <a href="{{ route('home') }}">شرایط استفاده</a>
        از کویر پرداز ارگ است.
    </p>

    <div class="kpa-auth-box__switch">
        حساب کاربری ندارید؟
        <a href="{{ route('register') }}">ثبت‌نام</a>
    </div>
</div>
