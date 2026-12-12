<?php

namespace App\Livewire\Auth;

use App\Services\Auth\AuthOtpService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('theme.layouts.auth')]
#[Title('ورود به حساب کاربری')]
class PhoneLogin extends Component
{
    public string $step = 'phone'; // phone | otp

    #[Validate('required|string|min:10|max:15')]
    public string $phone = '';

    public string $otp = '';

    public bool $remember = true;

    public int $resendIn = 0;

    public ?string $devOtpHint = null;

    public function sendCode(AuthOtpService $otp)
    {
        $this->validate([
            'phone' => ['required', 'string', 'min:10', 'max:15'],
        ], [
            'phone.required' => 'شماره موبایل را وارد کنید.',
        ]);

        $mobile = $otp->send(AuthOtpService::PURPOSE_LOGIN, $this->phone);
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

        $otp->send(AuthOtpService::PURPOSE_LOGIN, $this->phone);
        $this->resendIn = 60;
        $this->devOtpHint = $otp->localDevCode();
        $this->dispatch('otp-resent');
    }

    public function tick(): void
    {
        if ($this->resendIn > 0) {
            $this->resendIn--;
        }
    }

    public function verify(AuthOtpService $otp)
    {
        $this->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'کد پیامک‌شده را وارد کنید.',
            'otp.digits' => 'کد باید ۶ رقم باشد.',
        ]);

        $user = $otp->login($this->phone, $this->otp, $this->remember);
        $path = $otp->redirectPath($user);

        // Approved marketers/admins skip stale intended URLs (e.g. /affiliate apply).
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
        return view('livewire.auth.phone-login');
    }
}
