<?php

namespace App\Livewire\Auth;

use App\Services\Auth\AuthOtpService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('theme.layouts.auth')]
#[Title('ورود / ثبت‌نام')]
class PhoneLogin extends Component
{
    public string $step = 'phone'; // phone | otp

    #[Validate('required|string|min:10|max:15')]
    public string $phone = '';

    public string $otp = '';

    public string $name = '';

    public string $lastName = '';

    public bool $needsProfile = false;

    public bool $remember = true;

    public ?int $resendAvailableAt = null;

    public ?string $devOtpHint = null;

    public function sendCode(AuthOtpService $otp)
    {
        $this->validate([
            'phone' => ['required', 'string', 'min:10', 'max:15'],
        ], [
            'phone.required' => 'شماره موبایل را وارد کنید.',
        ]);

        $mobile = $otp->send(AuthOtpService::PURPOSE_ACCESS, $this->phone);
        $this->phone = $mobile;
        $this->otp = '';
        $this->needsProfile = ! $otp->accountExists($mobile);
        $this->step = 'otp';
        $this->startResendCooldown();
        $this->devOtpHint = $otp->localDevCode();
        $this->resetErrorBag('otp');
    }

    public function resend(AuthOtpService $otp)
    {
        if ($this->resendSecondsRemaining() > 0) {
            return;
        }

        $otp->send(AuthOtpService::PURPOSE_ACCESS, $this->phone);
        $this->needsProfile = ! $otp->accountExists($this->phone);
        $this->startResendCooldown();
        $this->devOtpHint = $otp->localDevCode();
        $this->dispatch('otp-resent');
    }

    public function resendSecondsRemaining(): int
    {
        if ($this->resendAvailableAt === null) {
            return 0;
        }

        return max(0, $this->resendAvailableAt - time());
    }

    private function startResendCooldown(): void
    {
        $this->resendAvailableAt = time() + 60;
    }

    public function verify(AuthOtpService $otp)
    {
        $rules = [
            'otp' => ['required', 'digits:6'],
        ];
        $messages = [
            'otp.required' => 'کد پیامک‌شده را وارد کنید.',
            'otp.digits' => 'کد باید ۶ رقم باشد.',
        ];

        if ($this->needsProfile) {
            $rules['name'] = ['required', 'string', 'min:2', 'max:80'];
            $rules['lastName'] = ['required', 'string', 'min:2', 'max:80'];
            $messages['name.required'] = 'نام را وارد کنید.';
            $messages['name.min'] = 'نام خیلی کوتاه است.';
            $messages['lastName.required'] = 'نام خانوادگی را وارد کنید.';
            $messages['lastName.min'] = 'نام خانوادگی خیلی کوتاه است.';
        }

        $this->validate($rules, $messages);

        $user = $otp->authenticate(
            $this->phone,
            $this->otp,
            $this->remember,
            $this->needsProfile ? $this->name : null,
            $this->needsProfile ? $this->lastName : null,
        );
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
        $this->name = '';
        $this->lastName = '';
        $this->needsProfile = false;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.auth.phone-login');
    }
}
