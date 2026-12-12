<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'اطلاعات حساب کاربری',
    'subtitle' => 'مشاهده و ویرایش اطلاعات حساب — عضویت از '.$memberSince,
])

@if (session()->has('account_success'))
    <div class="acc-alert acc-alert--success"><i class="fas fa-circle-check"></i> {{ session('account_success') }}</div>
@endif
@if($phoneChanged)
    <div class="acc-alert acc-alert--success"><i class="fas fa-mobile-screen"></i> شماره موبایل شما به‌روزرسانی شد. سفارش‌ها و رزروهای مرتبط با شماره جدید در پنل شما نمایش داده می‌شوند.</div>
@endif

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:14px;">

    {{-- اطلاعات پروفایل --}}
    <form wire:submit.prevent="saveProfile" class="acc-card" style="padding:18px 20px;">
        <div class="acc-section-title" style="margin-bottom:14px;"><i class="far fa-id-badge"></i> اطلاعات شخصی و کسب‌وکار</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
            <div class="acc-field">
                <label>نام <span class="req">*</span></label>
                <input type="text" class="acc-input" wire:model="name">
                @error('name') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field">
                <label>نام خانوادگی</label>
                <input type="text" class="acc-input" wire:model="last_name">
            </div>
            <div class="acc-field">
                <label>ایمیل</label>
                <input type="email" class="acc-input acc-input--ltr" wire:model="email" dir="ltr">
                @error('email') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div style="grid-column:1/-1;">
                <x-forms.province-city-select
                    :provinces="$provinces"
                    :cities="$cities"
                    :province-id="$provinceId"
                    field-class="acc-field"
                    input-class="acc-input"
                    error-class="acc-error-text"
                />
            </div>
            <div class="acc-field">
                <label>نام شرکت یا کسب‌وکار</label>
                <input type="text" class="acc-input" wire:model="company_name">
            </div>
            <div class="acc-field">
                <label>شناسه ملی / کد اقتصادی</label>
                <input type="text" class="acc-input acc-input--ltr" wire:model="national_id" dir="ltr">
            </div>
            <div class="acc-field" style="grid-column:1/-1;">
                <label>آدرس</label>
                <textarea class="acc-input" wire:model="address" rows="2"></textarea>
            </div>
        </div>

        <div style="margin-top:16px;">
            <button type="submit" class="acc-btn acc-btn--primary">ذخیره تغییرات</button>
        </div>
    </form>

    <div style="display:flex;flex-direction:column;gap:14px;">
        {{-- تغییر موبایل با OTP --}}
        <div class="acc-card" style="padding:18px 20px;">
            <div class="acc-section-title" style="margin-bottom:14px;">
                <i class="fas fa-mobile-screen-button" style="color:#93B029;"></i> تغییر شماره موبایل
            </div>
            <div style="font-size:11px;color:#454C59;line-height:1.9;margin-bottom:10px;background:#FDFBF4;border:1px solid #F0E6CC;border-radius:9px;padding:8px 12px;">
                شماره موبایل، کلید اتصال سفارش‌ها و رزروهای شماست. تغییر فقط پس از تأیید رمز عبور و کد پیامکی انجام می‌شود.
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>شماره موبایل جدید</label>
                <input type="tel" class="acc-input acc-input--ltr" wire:model="phone" dir="ltr">
                @error('phone') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور حساب</label>
                <input type="password" class="acc-input acc-input--ltr" wire:model="phone_change_password" dir="ltr" autocomplete="current-password">
                @error('phone_change_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            @if ($otpSent)
                <div class="acc-field" style="margin-bottom:11px;">
                    <label>کد تأیید پیامک‌شده</label>
                    <input type="text" class="acc-input acc-input--ltr" wire:model="phone_otp" dir="ltr" maxlength="6" inputmode="numeric">
                    @error('phone_otp') <p class="acc-error-text">{{ $message }}</p> @enderror
                </div>
                <button type="button" class="acc-btn acc-btn--primary" wire:click="confirmPhoneOtp" wire:loading.attr="disabled">تأیید و ذخیره شماره</button>
            @else
                <button type="button" class="acc-btn acc-btn--primary" wire:click="requestPhoneOtp" wire:loading.attr="disabled">ارسال کد تأیید</button>
            @endif
        </div>

        {{-- تغییر رمز عبور --}}
        <form wire:submit.prevent="changePassword" class="acc-card" style="padding:18px 20px;">
            <div class="acc-section-title" style="margin-bottom:14px;"><i class="fas fa-key"></i> تغییر رمز عبور</div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور فعلی</label>
                <input type="password" class="acc-input acc-input--ltr" wire:model="current_password" dir="ltr" autocomplete="current-password">
                @error('current_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور جدید (حداقل ۸ کاراکتر)</label>
                <input type="password" class="acc-input acc-input--ltr" wire:model="new_password" dir="ltr" autocomplete="new-password">
                @error('new_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>تکرار رمز عبور جدید</label>
                <input type="password" class="acc-input acc-input--ltr" wire:model="new_password_confirmation" dir="ltr" autocomplete="new-password">
            </div>
            <button type="submit" class="acc-btn acc-btn--primary">تغییر رمز عبور</button>
        </form>

        {{-- اطلاعات حساب --}}
        <div class="acc-card" style="padding:18px 20px;">
            <div class="acc-section-title" style="margin-bottom:12px;"><i class="fas fa-shield-halved"></i> اطلاعات حساب</div>
            <div style="font-size:12px;line-height:2.3;color:#13141C;">
                <div style="display:flex;justify-content:space-between;"><span style="color:#454C59;">شماره موبایل فعلی:</span> <b style="direction:ltr;">{{ FormatHelper::faNum(auth()->user()->phone ?? '—') }}</b></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:#454C59;">تاریخ عضویت:</span> <b>{{ $memberSince }}</b></div>
            </div>
            <div style="margin-top:14px;padding-top:12px;border-top:1px solid #EFF2EF;" wire:ignore>
                <form id="acc-logout-form-2" data-kp-logout action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            style="display:inline-flex;align-items:center;gap:7px;color:#B84B42;font-size:12px;font-weight:700;background:none;border:none;padding:0;cursor:pointer;font-family:inherit;">
                        <i class="fas fa-arrow-right-from-bracket"></i> خروج امن از حساب
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:1.4fr 1fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
