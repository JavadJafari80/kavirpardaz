<?php

namespace App\Livewire\Account;

use App\Helpers\FormatHelper;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

class ProfileForm extends AccountPage
{
    public string $name = '';

    public string $last_name = '';

    public string $phone = '';

    public string $email = '';

    public string $company_name = '';

    public string $national_id = '';

    public string $city = '';

    public string $address = '';

    // تغییر رمز
    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    // تغییر موبایل نیازمند تأیید رمز
    public string $phone_change_password = '';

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
    }

    public function saveProfile(): void
    {
        $user = auth()->user();

        $phoneChanged = preg_replace('/\D+/', '', $this->phone) !== preg_replace('/\D+/', '', (string) $user->phone);

        $rules = [
            'name' => 'required|string|max:60',
            'last_name' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:120|unique:users,email,'.$user->id,
            'company_name' => 'nullable|string|max:120',
            'national_id' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:500',
        ];

        // تغییر شماره موبایل فقط با تأیید رمز عبور — چون شماره، کلید اتصال سفارش‌ها و رزروهاست
        if ($phoneChanged) {
            $rules['phone'] = ['required', 'regex:/^09\d{9}$/'];
            $rules['phone_change_password'] = 'required|string';

            if (! Hash::check($this->phone_change_password, $user->password)) {
                throw ValidationException::withMessages([
                    'phone_change_password' => 'برای تغییر شماره موبایل، رمز عبور صحیح را وارد کنید.',
                ]);
            }

            $exists = \App\Models\User::where('phone', preg_replace('/\D+/', '', $this->phone))->where('id', '!=', $user->id)->exists();
            if ($exists) {
                throw ValidationException::withMessages([
                    'phone' => 'این شماره موبایل به حساب دیگری تعلق دارد.',
                ]);
            }
        }

        $this->validate($rules, [
            'name.required' => 'نام الزامی است.',
            'phone.required' => 'شماره موبایل الزامی است.',
            'phone.regex' => 'شماره موبایل معتبر نیست (نمونه: 09121234567).',
            'email.email' => 'فرمت ایمیل صحیح نیست.',
            'email.unique' => 'این ایمیل به حساب دیگری تعلق دارد.',
        ]);

        $user->update([
            'name' => $this->name,
            'last_name' => $this->last_name ?: null,
            'email' => $this->email ?: null,
            'company_name' => $this->company_name ?: null,
            'national_id' => $this->national_id ?: null,
            'city' => $this->city ?: null,
            'address' => $this->address ?: null,
        ]);

        if ($phoneChanged) {
            $user->update(['phone' => preg_replace('/\D+/', '', $this->phone)]);
            $this->phone_change_password = '';
            $this->phoneChanged = true;
        }

        session()->flash('account_success', 'اطلاعات حساب ذخیره شد.');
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

        return view('livewire.account.profile-form', [
            'memberSince' => FormatHelper::faDate($user->created_at),
        ]);
    }
}
