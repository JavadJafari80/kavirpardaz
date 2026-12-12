<?php

namespace App\Livewire\Auth;

use Packages\Settings\Helpers\SettingsHelper;
use App\Services\Auth\AuthOtpService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('theme.layouts.auth')]
#[Title('ثبت‌نام')]
class PhoneRegister extends Component
{
    public string $step = 'phone'; // phone | otp | profile

    public string $phone = '';

    public string $otp = '';

    public string $name = '';

    public string $last_name = '';

    public int $resendIn = 0;

    public ?string $devOtpHint = null;

    public function mount(): void
    {
        if (! SettingsHelper::get('allow_registration', true)) {
            $this->redirect(route('login'), navigate: false);
        }
    }

    public function sendCode(AuthOtpService $otp)
    {
        $this->validate([
            'phone' => ['required', 'string', 'min:10', 'max:15'],
        ], [
            'phone.required' => 'شماره موبایل را وارد کنید.',
        ]);

        $mobile = $otp->send(AuthOtpService::PURPOSE_REGISTER, $this->phone);
        $this->phone = $mobile;
        $this->otp = '';
        $this->step = 'otp';
        $this->resendIn = 60;
        $this->devOtpHint = $otp->localDevCode();
        $this->resetErrorBag('otp');
    }

    public function resend(AuthOtpService $otp)
    {
        if ($this->resendIn > 0) {
            return;
        }

        $otp->send(AuthOtpService::PURPOSE_REGISTER, $this->phone);
        $this->resendIn = 60;
        $this->devOtpHint = $otp->localDevCode();
    }

    public function tick(): void
    {
        if ($this->resendIn > 0) {
            $this->resendIn--;
        }
    }

    public function verifyOtp(AuthOtpService $otp)
    {
        $this->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'کد پیامک‌شده را وارد کنید.',
            'otp.digits' => 'کد باید ۶ رقم باشد.',
        ]);

        $otp->verifyCode(AuthOtpService::PURPOSE_REGISTER, $this->phone, $this->otp);
        $this->step = 'profile';
        $this->resetErrorBag();
    }

    public function complete(AuthOtpService $otp)
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
        ], [
            'name.required' => 'نام را وارد کنید.',
            'name.min' => 'نام خیلی کوتاه است.',
        ]);

        $user = $otp->register($this->phone, $this->otp, $this->name, $this->last_name ?: null);
        $path = $otp->redirectPath($user);

        if ($user->isAdmin() || $user->marketerProfile?->isApproved()) {
            return redirect()->to($path);
        }

        return redirect()->intended($path);
    }

    public function backToPhone(): void
    {
        $this->step = 'phone';
        $this->otp = '';
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.auth.phone-register');
    }
}
