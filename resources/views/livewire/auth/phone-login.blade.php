<div class="kpa-auth-box">
    <h1 class="kpa-auth-box__title">
        {{ $step === 'otp' ? 'تأیید شماره موبایل' : 'ورود / ثبت‌نام' }}
    </h1>
    <p class="kpa-auth-box__sub">
        @if($step === 'phone')
            شماره موبایل خود را وارد کنید. اگر حساب داشته باشید وارد می‌شوید و در غیر این صورت حساب شما ساخته می‌شود.
        @else
            کد تأیید به شماره
            <strong dir="ltr">{{ $phone }}</strong>
            پیامک شد.
            @if($needsProfile)
                نام و نام خانوادگی خود را هم وارد کنید.
            @endif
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
                <span wire:loading.remove wire:target="sendCode">ادامه</span>
                <span wire:loading wire:target="sendCode">در حال ارسال کد…</span>
            </button>
        </form>
    @else
        <form wire:submit="verify">
            @if($needsProfile)
                <div class="kpa-field">
                    <label class="kpa-label" for="login-name">نام</label>
                    <input id="login-name"
                           type="text"
                           autocomplete="given-name"
                           wire:model="name"
                           autofocus
                           class="kpa-input @error('name') is-invalid @enderror">
                    @error('name') <div class="kpa-error">{{ $message }}</div> @enderror
                </div>
                <div class="kpa-field">
                    <label class="kpa-label" for="login-last-name">نام خانوادگی</label>
                    <input id="login-last-name"
                           type="text"
                           autocomplete="family-name"
                           wire:model="lastName"
                           class="kpa-input @error('lastName') is-invalid @enderror">
                    @error('lastName') <div class="kpa-error">{{ $message }}</div> @enderror
                </div>
            @endif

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
                       @unless($needsProfile) autofocus @endunless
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

            <div
                class="kpa-auth-box__meta"
                x-data="{
                    left: {{ $this->resendSecondsRemaining() }},
                    timer: null,
                    start() {
                        this.stop()
                        this.timer = setInterval(() => {
                            if (this.left > 0) this.left--
                            if (this.left <= 0) this.stop()
                        }, 1000)
                    },
                    stop() {
                        if (this.timer) clearInterval(this.timer)
                        this.timer = null
                    },
                }"
                x-init="start()"
                x-on:otp-resent.window="left = 60; start()"
            >
                <button type="button" wire:click="backToPhone">ویرایش شماره</button>
                <span>·</span>
                <span x-show="left > 0" x-cloak><span x-text="left"></span> ثانیه تا ارسال مجدد</span>
                <button type="button" wire:click="resend" x-show="left <= 0" x-cloak>ارسال مجدد کد</button>
            </div>
        </form>
    @endif

    <p class="kpa-auth-box__legal">
        ادامه به معنای پذیرش
        <a href="{{ route('home') }}">شرایط استفاده</a>
        از کویر پرداز ارگ است.
    </p>
</div>
