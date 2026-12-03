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
        <div style="font-size:13px;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px;"><i class="far fa-id-badge" style="color:#076E57;"></i> اطلاعات شخصی و کسب‌وکار</div>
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
                <input type="email" class="acc-input" wire:model="email" style="direction:ltr;">
                @error('email') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field">
                <label>شهر</label>
                <input type="text" class="acc-input" wire:model="city">
            </div>
            <div class="acc-field">
                <label>نام شرکت یا کسب‌وکار</label>
                <input type="text" class="acc-input" wire:model="company_name">
            </div>
            <div class="acc-field">
                <label>شناسه ملی / کد اقتصادی</label>
                <input type="text" class="acc-input" wire:model="national_id" style="direction:ltr;">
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
            <div style="font-size:13px;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
                <i class="fas fa-mobile-screen-button" style="color:#93B029;"></i> تغییر شماره موبایل
            </div>
            <div style="font-size:11px;color:#454C59;line-height:1.9;margin-bottom:10px;background:#FDFBF4;border:1px solid #F0E6CC;border-radius:9px;padding:8px 12px;">
                شماره موبایل، کلید اتصال سفارش‌ها و رزروهای شماست. تغییر فقط پس از تأیید رمز عبور و کد پیامکی انجام می‌شود.
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>شماره موبایل جدید</label>
                <input type="tel" class="acc-input" wire:model="phone" style="direction:ltr;">
                @error('phone') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور حساب</label>
                <input type="password" class="acc-input" wire:model="phone_change_password" style="direction:ltr;" autocomplete="current-password">
                @error('phone_change_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            @if ($otpSent)
                <div class="acc-field" style="margin-bottom:11px;">
                    <label>کد تأیید پیامک‌شده</label>
                    <input type="text" class="acc-input" wire:model="phone_otp" style="direction:ltr;" maxlength="6" inputmode="numeric">
                    @error('phone_otp') <p class="acc-error-text">{{ $message }}</p> @enderror
                </div>
                <button type="button" class="acc-btn acc-btn--primary" wire:click="confirmPhoneOtp" wire:loading.attr="disabled">تأیید و ذخیره شماره</button>
            @else
                <button type="button" class="acc-btn acc-btn--primary" wire:click="requestPhoneOtp" wire:loading.attr="disabled">ارسال کد تأیید</button>
            @endif
        </div>

        {{-- تغییر رمز عبور --}}
        <form wire:submit.prevent="changePassword" class="acc-card" style="padding:18px 20px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px;"><i class="fas fa-key" style="color:#076E57;"></i> تغییر رمز عبور</div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور فعلی</label>
                <input type="password" class="acc-input" wire:model="current_password" style="direction:ltr;" autocomplete="current-password">
                @error('current_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>رمز عبور جدید (حداقل ۸ کاراکتر)</label>
                <input type="password" class="acc-input" wire:model="new_password" style="direction:ltr;" autocomplete="new-password">
                @error('new_password') <p class="acc-error-text">{{ $message }}</p> @enderror
            </div>
            <div class="acc-field" style="margin-bottom:11px;">
                <label>تکرار رمز عبور جدید</label>
                <input type="password" class="acc-input" wire:model="new_password_confirmation" style="direction:ltr;" autocomplete="new-password">
            </div>
            <button type="submit" class="acc-btn acc-btn--primary">تغییر رمز عبور</button>
        </form>

        {{-- اطلاعات حساب --}}
        <div class="acc-card" style="padding:18px 20px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:12px;display:flex;align-items:center;gap:8px;"><i class="fas fa-shield-halved" style="color:#076E57;"></i> اطلاعات حساب</div>
            <div style="font-size:12px;line-height:2.3;color:#13141C;">
                <div style="display:flex;justify-content:space-between;"><span style="color:#454C59;">شماره موبایل فعلی:</span> <b style="direction:ltr;">{{ FormatHelper::faNum(auth()->user()->phone ?? '—') }}</b></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:#454C59;">تاریخ عضویت:</span> <b>{{ $memberSince }}</b></div>
            </div>
            <div style="margin-top:14px;padding-top:12px;border-top:1px solid #EFF2EF;">
                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('acc-logout-form-2').submit();"
                   style="display:inline-flex;align-items:center;gap:7px;color:#B84B42;font-size:12px;font-weight:700;text-decoration:none;">
                    <i class="fas fa-arrow-right-from-bracket"></i> خروج امن از حساب
                </a>
                <form id="acc-logout-form-2" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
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
