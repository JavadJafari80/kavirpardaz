<?php

namespace Packages\Account\Http\Livewire;

use App\Helpers\FormatHelper;
use App\Livewire\Concerns\WithProvinceCitySelect;
use Packages\Account\Services\PhoneOtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

class ProfileForm extends AccountPage
{
    use WithProvinceCitySelect;

    public string $name = '';

    public string $last_name = '';

    public string $phone = '';

    public string $email = '';

    public string $company_name = '';

    public string $national_id = '';

    public string $city = '';

    public string $address = '';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public string $phone_change_password = '';

    public string $phone_otp = '';

    public bool $otpSent = false;

    public bool $phoneChanged = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->last_name = (string) ($user->last_name ?? '');
        $this->phone = (string) ($user->phone ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->company_name = (string) ($user->company_name ?? '');
        $this->national_id = (string) ($user->national_id ?? '');
        $this->city = (string) ($user->city ?? '');
        $this->address = (string) ($user->address ?? '');
        $this->hydrateProvinceCitySelect($this->city);
    }

    public function saveProfile(): void
    {
        $user = auth()->user();

        $this->validate(array_merge([
            'name' => 'required|string|max:60',
            'last_name' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:120|unique:users,email,'.$user->id,
            'company_name' => 'nullable|string|max:120',
            'national_id' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ], $this->provinceCityValidationRules()), array_merge([
            'name.required' => 'نام الزامی است.',
            'email.email' => 'فرمت ایمیل صحیح نیست.',
            'email.unique' => 'این ایمیل به حساب دیگری تعلق دارد.',
        ], $this->provinceCityValidationMessages()));

        $this->syncProvinceCityNames();

        // Phone is never changed here — only via OTP confirmation.
        $user->update([
            'name' => $this->name,
            'last_name' => $this->last_name ?: null,
            'email' => $this->email ?: null,
            'company_name' => $this->company_name ?: null,
            'national_id' => $this->national_id ?: null,
            'city' => $this->city ?: null,
            'address' => $this->address ?: null,
        ]);

        $this->phone = (string) ($user->fresh()->phone ?? '');

        session()->flash('account_success', 'اطلاعات حساب ذخیره شد.');
    }

    public function requestPhoneOtp(PhoneOtpService $otp): void
    {
        $this->validate([
            'phone' => ['required', 'regex:/^09\d{9}$/'],
            'phone_change_password' => 'required|string',
        ], [
            'phone.required' => 'شماره موبایل الزامی است.',
            'phone.regex' => 'شماره موبایل معتبر نیست (نمونه: 09121234567).',
            'phone_change_password.required' => 'برای تغییر شماره موبایل، رمز عبور را وارد کنید.',
        ]);

        $otp->request(auth()->user(), $this->phone, $this->phone_change_password);

        $this->otpSent = true;
        $this->phone_otp = '';
        session()->flash('account_success', 'کد تأیید به شماره واردشده ارسال شد.');
    }

    public function confirmPhoneOtp(PhoneOtpService $otp): void
    {
        $this->validate([
            'phone' => ['required', 'regex:/^09\d{9}$/'],
            'phone_otp' => ['required', 'digits:6'],
        ], [
            'phone_otp.required' => 'کد تأیید را وارد کنید.',
            'phone_otp.digits' => 'کد تأیید باید ۶ رقم باشد.',
        ]);

        $mobile = $otp->confirm(auth()->user(), $this->phone, $this->phone_otp);

        $this->phone = $mobile;
        $this->phone_otp = '';
        $this->phone_change_password = '';
        $this->otpSent = false;
        $this->phoneChanged = true;

        session()->flash('account_success', 'شماره موبایل با موفقیت تأیید و ذخیره شد.');
    }

    public function changePassword(): void
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'رمز عبور فعلی را وارد کنید.',
            'new_password.required' => 'رمز عبور جدید را وارد کنید.',
            'new_password.min' => 'رمز عبور جدید باید حداقل ۸ کاراکتر باشد.',
            'new_password.confirmed' => 'تکرار رمز عبور جدید مطابقت ندارد.',
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'رمز عبور فعلی صحیح نیست.',
            ]);
        }

        $user->update(['password' => Hash::make($this->new_password)]);

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        session()->flash('account_success', 'رمز عبور با موفقیت تغییر کرد.');
    }

    #[Title('اطلاعات حساب | پنل کاربری')]
    public function render()
    {
        $user = auth()->user();

        return view('livewire.account.profile-form', array_merge([
            'memberSince' => FormatHelper::faDate($user->created_at),
        ], $this->provinceCitySelectData()));
    }
}
