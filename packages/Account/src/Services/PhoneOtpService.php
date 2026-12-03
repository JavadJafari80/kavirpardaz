<?php

namespace Packages\Account\Services;

use App\Models\User;
use App\Services\Sms\SmsPatternDispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Binds a mobile number to a user account only after SMS OTP proof.
 * Cache-backed; no migration required.
 */
class PhoneOtpService
{
    public const TTL_SECONDS = 300;

    public const MAX_SENDS_PER_HOUR = 5;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const EVENT_KEY = 'auth.mobile_change';

    public function __construct(private SmsPatternDispatcher $sms) {}

    public function request(User $user, string $rawMobile, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'phone_change_password' => 'برای تغییر شماره موبایل، رمز عبور صحیح را وارد کنید.',
            ]);
        }

        $mobile = $this->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages([
                'phone' => 'شماره موبایل معتبر نیست (نمونه: 09121234567).',
            ]);
        }

        if ($mobile === preg_replace('/\D+/', '', (string) $user->phone)) {
            throw ValidationException::withMessages([
                'phone' => 'این شماره هم‌اکنون روی حساب شما ثبت است.',
            ]);
        }

        // Uniform message — do not disclose whether the number belongs to another user.
        if (User::query()->where('phone', $mobile)->where('id', '!=', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'امکان تأیید این شماره در حال حاضر وجود ندارد. کمی بعد دوباره تلاش کنید.',
            ]);
        }

        $sendKey = $this->sendRateKey($user->id);
        $sends = (int) Cache::get($sendKey, 0);
        if ($sends >= self::MAX_SENDS_PER_HOUR) {
            throw ValidationException::withMessages([
                'phone' => 'تعداد درخواست کد بیش از حد مجاز است. یک ساعت دیگر تلاش کنید.',
            ]);
        }

        $code = app()->runningUnitTests()
            ? '123456'
            : (string) random_int(100000, 999999);

        Cache::put($this->otpKey($user->id, $mobile), [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'mobile' => $mobile,
        ], self::TTL_SECONDS);

        Cache::put($sendKey, $sends + 1, now()->addHour());

        if (app()->runningUnitTests()) {
            // Avoid real SMS / disabled gateway during PHPUnit (sqlite memory).
            return;
        }

        $result = $this->sms->send(
            self::EVENT_KEY,
            $mobile,
            ['CODE' => $code],
            ['dedupe_key' => 'otp:'.$user->id.':'.$mobile, 'dedupe_seconds' => 30]
        );

        if (! $result->success) {
            Cache::forget($this->otpKey($user->id, $mobile));
            throw ValidationException::withMessages([
                'phone' => 'ارسال پیامک تأیید ناموفق بود. لطفاً دوباره تلاش کنید.',
            ]);
        }
    }

    public function confirm(User $user, string $rawMobile, string $code): string
    {
        $mobile = $this->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages([
                'phone' => 'شماره موبایل معتبر نیست (نمونه: 09121234567).',
            ]);
        }

        $key = $this->otpKey($user->id, $mobile);
        $payload = Cache::get($key);

        if (! is_array($payload) || empty($payload['hash'])) {
            throw ValidationException::withMessages([
                'phone_otp' => 'کد تأیید نامعتبر یا منقضی شده است. دوباره درخواست کد دهید.',
            ]);
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($key);
            throw ValidationException::withMessages([
                'phone_otp' => 'تعداد تلاش بیش از حد مجاز است. دوباره درخواست کد دهید.',
            ]);
        }

        if (! Hash::check(trim($code), (string) $payload['hash'])) {
            $payload['attempts'] = $attempts + 1;
            Cache::put($key, $payload, self::TTL_SECONDS);
            throw ValidationException::withMessages([
                'phone_otp' => 'کد تأیید نادرست است.',
            ]);
        }

        if (User::query()->where('phone', $mobile)->where('id', '!=', $user->id)->exists()) {
            Cache::forget($key);
            throw ValidationException::withMessages([
                'phone' => 'امکان تأیید این شماره در حال حاضر وجود ندارد. کمی بعد دوباره تلاش کنید.',
            ]);
        }

        Cache::forget($key);
        $user->update(['phone' => $mobile]);

        return $mobile;
    }

    public function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (preg_match('/^09\d{9}$/', $digits)) {
            return $digits;
        }

        return null;
    }

    private function otpKey(int $userId, string $mobile): string
    {
        return 'phone_otp:'.$userId.':'.$mobile;
    }

    private function sendRateKey(int $userId): string
    {
        return 'phone_otp_send:'.$userId;
    }
}
