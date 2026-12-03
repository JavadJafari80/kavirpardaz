<div class="kpa-auth-box" @if($step === 'otp' && $resendIn > 0) wire:poll.1s="tick" @endif>
    <h1 class="kpa-auth-box__title">
        @if($step === 'profile') تکمیل اطلاعات
        @elseif($step === 'otp') تأیید شماره موبایل
        @else ثبت‌نام
        @endif
    </h1>
    <p class="kpa-auth-box__sub">
        @if($step === 'phone')
            شماره موبایل خود را وارد کنید تا کد تأیید برایتان ارسال شود.
        @elseif($step === 'otp')
            کد تأیید به شماره
            <strong dir="ltr">{{ $phone }}</strong>
            پیامک شد.
        @else
            نام خود را وارد کنید تا حساب کاربری ساخته شود.
        @endif
    </p>

    @if($step === 'phone')
        <form wire:submit="sendCode">
            <div class="kpa-field">
                <label class="kpa-label" for="reg-phone">شماره موبایل</label>
                <input id="reg-phone"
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

            <button type="submit" class="kpa-btn" wire:loading.attr="disabled" wire:target="sendCode">
                <span wire:loading.remove wire:target="sendCode">ادامه</span>
                <span wire:loading wire:target="sendCode">در حال ارسال کد…</span>
            </button>
        </form>
    @elseif($step === 'otp')
        <form wire:submit="verifyOtp">
            <div class="kpa-field">
                <label class="kpa-label" for="reg-otp">کد تأیید</label>
                <input id="reg-otp"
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

            <button type="submit" class="kpa-btn" wire:loading.attr="disabled" wire:target="verifyOtp">
                <span wire:loading.remove wire:target="verifyOtp">تأیید</span>
                <span wire:loading wire:target="verifyOtp">در حال بررسی…</span>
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
    @else
        <form wire:submit="complete">
            <div class="kpa-field">
                <label class="kpa-label" for="reg-name">نام</label>
                <input id="reg-name"
                       type="text"
                       wire:model="name"
                       autocomplete="given-name"
                       autofocus
                       class="kpa-input @error('name') is-invalid @enderror"
                       placeholder="نام">
                @error('name') <div class="kpa-error">{{ $message }}</div> @enderror
            </div>

            <div class="kpa-field">
                <label class="kpa-label" for="reg-last">نام خانوادگی <span style="color:#8A938D;font-weight:500;">(اختیاری)</span></label>
                <input id="reg-last"
                       type="text"
                       wire:model="last_name"
                       autocomplete="family-name"
                       class="kpa-input"
                       placeholder="نام خانوادگی">
            </div>

            <button type="submit" class="kpa-btn" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="complete">ثبت‌نام</span>
                <span wire:loading wire:target="complete">در حال ایجاد حساب…</span>
            </button>
        </form>
    @endif

    <p class="kpa-auth-box__legal">
        ثبت‌نام شما به معنای پذیرش
        <a href="{{ route('home') }}">شرایط استفاده</a>
        از کویر پرداز ارگ است.
    </p>

    <div class="kpa-auth-box__switch">
        قبلاً ثبت‌نام کرده‌اید؟
        <a href="{{ route('login') }}">ورود</a>
    </div>
</div>
