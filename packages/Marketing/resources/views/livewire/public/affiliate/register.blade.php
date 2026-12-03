@push('styles')
    @vite('resources/css/public/affiliate.css')
@endpush

<div class="kpa-page kpa-affiliate" wire:poll.1s="tick">
    <div class="kpa-affiliate-wrap">
        <section class="kpa-affiliate-hero">
            <h1>ثبت‌نام بازاریاب</h1>
            <p>شماره موبایل، تأیید کد یکبارمصرف و تکمیل پروفایل.</p>
        </section>

        <div class="kpa-affiliate-card">
            <div class="kpa-affiliate-steps">
                <span class="{{ $step === 'phone' ? 'is-active' : '' }}">۱. موبایل</span>
                <span>·</span>
                <span class="{{ $step === 'otp' ? 'is-active' : '' }}">۲. کد تأیید</span>
                <span>·</span>
                <span class="{{ $step === 'profile' ? 'is-active' : '' }}">۳. پروفایل</span>
            </div>

            @if ($step === 'phone')
                <form wire:submit="sendCode" class="kpa-affiliate-form">
                    <label>
                        شماره موبایل
                        <input type="tel" wire:model="phone" dir="ltr" placeholder="۰۹۱۲۱۲۳۴۵۶۷" autocomplete="tel">
                        @error('phone') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    </label>
                    <button type="submit" class="kpa-affiliate-btn">دریافت کد</button>
                </form>
            @elseif ($step === 'otp')
                <form wire:submit="verifyOtp" class="kpa-affiliate-form">
                    <p style="font-size:.85rem;color:#5b6b66">کد به {{ $phone }} ارسال شد.</p>
                    @if ($devOtpHint)
                        <p class="kpa-affiliate-hint">محیط توسعه: کد {{ $devOtpHint }}</p>
                    @endif
                    <label>
                        کد ۶ رقمی
                        <input type="text" wire:model="otp" maxlength="6" dir="ltr" inputmode="numeric" autocomplete="one-time-code">
                        @error('otp') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    </label>
                    <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
                        <button type="submit" class="kpa-affiliate-btn">تأیید کد</button>
                        <button type="button" class="kpa-affiliate-btn kpa-affiliate-btn--ghost" wire:click="backToPhone">تغییر شماره</button>
                        <button type="button" class="kpa-affiliate-btn kpa-affiliate-btn--ghost" wire:click="resend" @disabled($resendIn > 0)>
                            ارسال مجدد@if($resendIn > 0) ({{ $resendIn }}) @endif
                        </button>
                    </div>
                </form>
            @else
                <form wire:submit="submit" class="kpa-affiliate-form">
                    <label>
                        نام
                        <input type="text" wire:model="name">
                        @error('name') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    </label>
                    <label>
                        نام خانوادگی
                        <input type="text" wire:model="last_name">
                        @error('last_name') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    </label>
                    <label>
                        کد ملی
                        <input type="text" wire:model="national_id" dir="ltr">
                    </label>
                    <label>
                        شهر
                        <input type="text" wire:model="city">
                    </label>
                    <label>
                        آدرس
                        <textarea wire:model="address" rows="2"></textarea>
                    </label>
                    <label>
                        سوابق فعالیت بازاریابی
                        <textarea wire:model="marketing_experience" rows="3"></textarea>
                    </label>
                    <label style="display:flex;align-items:flex-start;gap:.5rem">
                        <input type="checkbox" wire:model="terms_accepted" style="margin-top:.35rem">
                        <span>قوانین همکاری در فروش را می‌پذیرم.</span>
                    </label>
                    @error('terms_accepted') <span class="kpa-affiliate-error">{{ $message }}</span> @enderror
                    <button type="submit" class="kpa-affiliate-btn">ثبت درخواست</button>
                </form>
            @endif
        </div>
    </div>
</div>