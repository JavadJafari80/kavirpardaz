<?php

namespace Packages\Marketing\Http\Livewire\Public;

use Packages\Marketing\Services\MarketerRegistrationService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('ثبت‌نام بازاریاب | کویر پرداز ارگ')]
class Register extends Component
{
    public string $step = 'phone';

    public string $phone = '';

    public string $otp = '';

    public string $name = '';

    public string $last_name = '';

    public string $national_id = '';

    public string $city = '';

    public string $address = '';

    public string $marketing_experience = '';

    public bool $terms_accepted = false;

    public int $resendIn = 0;

    public ?string $devOtpHint = null;

    public function mount(): void
    {
        $user = auth()->user();

        // Guests must log in first, then continue marketer application.
        if (! $user) {
            session()->put('url.intended', route('affiliate', ['apply' => 1]));
            $this->redirect(route('login'), navigate: false);

            return;
        }

        // Logged-in users never stay on guest registration.
        if ($user->marketerProfile?->isApproved()) {
            $this->redirect(route('marketer.dashboard'), navigate: false);

            return;
        }

        if ($user->marketerProfile) {
            $this->redirect(route('affiliate.pending'), navigate: false);

            return;
        }

        // Authenticated without marketer profile → apply on landing (no OTP register).
        $this->redirect(route('affiliate', ['apply' => 1]), navigate: false);
    }

    public function sendCode(MarketerRegistrationService $registration): void
    {
        if (auth()->check()) {
            $this->redirect(route('affiliate', ['apply' => 1]), navigate: false);

            return;
        }

        $this->validate([
            'phone' => ['required', 'string', 'min:10', 'max:15'],
        ], [
            'phone.required' => 'شماره موبایل را وارد کنید.',
        ]);

        try {
            $this->phone = $registration->sendOtp($this->phone);
            $this->otp = '';
            $this->step = 'otp';
            $this->resendIn = 60;
            $this->devOtpHint = app()->environment(['local', 'testing']) ? (config('auth.otp.local_code') ?: '123456') : null;
            $this->resetErrorBag('otp');
        } catch (ValidationException $e) {
            throw $e;
        }
    }

    public function resend(MarketerRegistrationService $registration): void
    {
        if (auth()->check() || $this->resendIn > 0 || $this->phone === '') {
            return;
        }

        try {
            $registration->sendOtp($this->phone);
            $this->resendIn = 60;
        } catch (ValidationException $e) {
            throw $e;
        }
    }

    public function tick(): void
    {
        if ($this->resendIn > 0) {
            $this->resendIn--;
        }
    }

    public function verifyOtp(MarketerRegistrationService $registration): void
    {
        if (auth()->check()) {
            $this->redirect(route('affiliate', ['apply' => 1]), navigate: false);

            return;
        }

        $this->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'کد پیامک‌شده را وارد کنید.',
            'otp.digits' => 'کد باید ۶ رقم باشد.',
        ]);

        $registration->verifyOtp($this->phone, $this->otp);
        $this->step = 'profile';
        $this->resetErrorBag();
    }

    public function submit(MarketerRegistrationService $registration)
    {
        if (auth()->check()) {
            return redirect()->route('affiliate', ['apply' => 1]);
        }

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'national_id' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'marketing_experience' => ['nullable', 'string', 'max:2000'],
            'terms_accepted' => ['accepted'],
        ], [
            'name.required' => 'نام را وارد کنید.',
            'terms_accepted.accepted' => 'پذیرش قوانین همکاری الزامی است.',
        ]);

        $registration->register($this->phone, $this->otp, [
            'name' => $this->name,
            'last_name' => $this->last_name,
            'national_id' => $this->national_id ?: null,
            'city' => $this->city ?: null,
            'address' => $this->address ?: null,
            'marketing_experience' => $this->marketing_experience ?: null,
            'terms_accepted' => $this->terms_accepted,
        ]);

        session()->flash('success', 'درخواست همکاری ثبت شد و پس از بررسی فعال می‌شود.');

        return redirect()->route('affiliate.pending');
    }

    public function backToPhone(): void
    {
        $this->step = 'phone';
        $this->otp = '';
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.public.affiliate.register');
    }
}
