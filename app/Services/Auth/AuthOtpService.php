<?php

namespace App\Services\Auth;

use Packages\Settings\Helpers\SettingsHelper;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Sms\SmsPatternDispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Phone OTP login / register. Cache-backed codes; SMS via auth.login_otp / auth.register_otp.
 */
class AuthOtpService
{
    public const TTL_SECONDS = 300;

    public const MAX_SENDS_PER_HOUR = 5;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_REGISTER = 'register';

    /** One code for both an existing account and a first visit. */
    public const PURPOSE_ACCESS = 'access';

    public function __construct(private SmsPatternDispatcher $sms) {}

    public function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        // Accept 09xxxxxxxxx or 9xxxxxxxxx / 989xxxxxxxxx
        if (preg_match('/^09\d{9}$/', $digits)) {
            return $digits;
        }
        if (preg_match('/^9\d{9}$/', $digits)) {
            return '0'.$digits;
        }
        if (preg_match('/^989\d{9}$/', $digits)) {
            return '0'.substr($digits, 2);
        }

        return null;
    }

    public function send(string $purpose, string $rawMobile): string
    {
        $mobile = $this->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages([
                'phone' => 'شماره موبایل معتبر نیست (نمونه: ۰۹۱۲۱۲۳۴۵۶۷).',
            ]);
        }

        $user = User::query()->where('phone', $mobile)->first();

        if ($purpose === self::PURPOSE_LOGIN && ! $user) {
            throw ValidationException::withMessages([
                'phone' => 'حسابی با این شماره یافت نشد. ابتدا ثبت‌نام کنید.',
            ]);
        }

        $openingAccount = $purpose === self::PURPOSE_REGISTER
            || ($purpose === self::PURPOSE_ACCESS && ! $user);

        if ($openingAccount && ! SettingsHelper::get('allow_registration', true)) {
            throw ValidationException::withMessages([
                'phone' => 'ثبت‌نام در حال حاضر غیرفعال است.',
            ]);
        }

        if ($purpose === self::PURPOSE_REGISTER && $user) {
            throw ValidationException::withMessages([
                'phone' => 'این شماره قبلاً ثبت شده است. وارد شوید.',
            ]);
        }

        $sendKey = $this->sendRateKey($purpose, $mobile);
        $sends = (int) Cache::get($sendKey, 0);
        if ($sends >= self::MAX_SENDS_PER_HOUR) {
            throw ValidationException::withMessages([
                'phone' => 'تعداد درخواست کد بیش از حد مجاز است. کمی بعد تلاش کنید.',
            ]);
        }

        $code = $this->generateCode();

        Cache::put($this->otpKey($purpose, $mobile), [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'mobile' => $mobile,
            'purpose' => $purpose,
        ], self::TTL_SECONDS);

        Cache::put($sendKey, $sends + 1, now()->addHour());

        if ($this->shouldBypassSmsDelivery()) {
            Log::info('auth otp local bypass', [
                'purpose' => $purpose,
                'mobile' => $mobile,
                'code' => $code,
            ]);

            return $mobile;
        }

        $event = $openingAccount ? 'auth.register_otp' : 'auth.login_otp';
        $result = $this->sms->send(
            $event,
            $mobile,
            ['CODE' => $code],
            ['dedupe_key' => 'auth_otp:'.$purpose.':'.$mobile, 'dedupe_seconds' => 30]
        );

        if (! $result->success) {
            Cache::forget($this->otpKey($purpose, $mobile));
            throw ValidationException::withMessages([
                'phone' => 'ارسال پیامک ناموفق بود. لطفاً دوباره تلاش کنید.',
            ]);
        }

        return $mobile;
    }

    /**
     * Fixed OTP shown in local UI when SMS bypass is active.
     */
    public function localDevCode(): ?string
    {
        if (! $this->shouldBypassSmsDelivery()) {
            return null;
        }

        $code = trim((string) config('auth.otp.local_code', '123456'));

        return $code !== '' ? $code : '123456';
    }

    private function generateCode(): string
    {
        if (app()->runningUnitTests()) {
            return '123456';
        }

        if ($this->shouldBypassSmsDelivery()) {
            $fixed = trim((string) config('auth.otp.local_code', '123456'));

            return $fixed !== '' ? $fixed : '123456';
        }

        return (string) random_int(100000, 999999);
    }

    private function shouldBypassSmsDelivery(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        if (! app()->environment('local')) {
            return false;
        }

        return (bool) config('auth.otp.bypass_sms', true);
    }

    public function verifyCode(string $purpose, string $rawMobile, string $code): string
    {
        $mobile = $this->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages([
                'phone' => 'شماره موبایل معتبر نیست.',
            ]);
        }

        $key = $this->otpKey($purpose, $mobile);
        $payload = Cache::get($key);

        if (! is_array($payload) || empty($payload['hash'])) {
            throw ValidationException::withMessages([
                'otp' => 'کد تأیید نامعتبر یا منقضی شده است. دوباره درخواست دهید.',
            ]);
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($key);
            throw ValidationException::withMessages([
                'otp' => 'تعداد تلاش بیش از حد مجاز است. دوباره درخواست کد دهید.',
            ]);
        }

        if (! Hash::check(trim($code), (string) $payload['hash'])) {
            $payload['attempts'] = $attempts + 1;
            Cache::put($key, $payload, self::TTL_SECONDS);
            throw ValidationException::withMessages([
                'otp' => 'کد تأیید نادرست است.',
            ]);
        }

        // Mark verified — keep cache briefly so register can complete name step
        Cache::put($this->verifiedKey($purpose, $mobile), true, self::TTL_SECONDS);
        Cache::forget($key);

        return $mobile;
    }

    /**
     * Verify the shared access code, then sign in the existing account or open a new one.
     */
    public function accountExists(string $rawMobile): bool
    {
        $mobile = $this->normalize($rawMobile);

        return $mobile !== null && User::query()->where('phone', $mobile)->exists();
    }

    public function authenticate(string $rawMobile, string $code, bool $remember = true, ?string $name = null, ?string $lastName = null): User
    {
        $mobile = $this->verifyCode(self::PURPOSE_ACCESS, $rawMobile, $code);
        $user = User::query()->where('phone', $mobile)->first();

        if ($user) {
            Auth::login($user, $remember);
            $this->regenerateSession();
            Cache::forget($this->verifiedKey(self::PURPOSE_ACCESS, $mobile));

            return $user;
        }

        if (! SettingsHelper::get('allow_registration', true)) {
            throw ValidationException::withMessages([
                'phone' => 'ثبت‌نام در حال حاضر غیرفعال است.',
            ]);
        }

        Cache::put($this->verifiedKey(self::PURPOSE_REGISTER, $mobile), true, self::TTL_SECONDS);
        Cache::forget($this->verifiedKey(self::PURPOSE_ACCESS, $mobile));

        return $this->register($mobile, $code, (string) $name, $lastName);
    }

    public function login(string $rawMobile, string $code, bool $remember = true): User
    {
        $mobile = $this->verifyCode(self::PURPOSE_LOGIN, $rawMobile, $code);
        $user = User::query()->where('phone', $mobile)->first();
        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => 'حسابی با این شماره یافت نشد.',
            ]);
        }

        Auth::login($user, $remember);
        $this->regenerateSession();

        return $user;
    }

    public function register(string $rawMobile, string $code, string $name, ?string $lastName = null): User
    {
        $mobile = $this->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages(['phone' => 'شماره موبایل معتبر نیست.']);
        }

        // Accept either fresh verify in same request or previously verified step
        if (! Cache::get($this->verifiedKey(self::PURPOSE_REGISTER, $mobile))) {
            $this->verifyCode(self::PURPOSE_REGISTER, $rawMobile, $code);
        }

        if (User::query()->where('phone', $mobile)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'این شماره قبلاً ثبت شده است. وارد شوید.',
            ]);
        }

        $name = trim($name);
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'نام را وارد کنید.',
            ]);
        }

        $user = User::query()->create([
            'name' => $name,
            'last_name' => $lastName ? trim($lastName) : null,
            'phone' => $mobile,
            'email' => $this->syntheticEmail($mobile),
            'password' => Hash::make(Str::random(40)),
            'email_verified_at' => now(),
        ]);

        $defaultRole = Role::query()->where('role_type', 'user')->first();
        if ($defaultRole) {
            UserRole::query()->create([
                'user_id' => $user->id,
                'role_id' => $defaultRole->id,
            ]);
        }

        Cache::forget($this->verifiedKey(self::PURPOSE_REGISTER, $mobile));

        Auth::login($user, true);
        $this->regenerateSession();

        return $user;
    }

    public function redirectPath(User $user): string
    {
        if ($user->isAdmin()) {
            return route('admin.dashboard');
        }

        if ($user->marketerProfile?->isApproved()) {
            return route('marketer.dashboard');
        }

        if ($user->marketerProfile) {
            return route('affiliate.pending');
        }

        return route('account.dashboard');
    }

    private function regenerateSession(): void
    {
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }
    }

    private function syntheticEmail(string $mobile): string
    {
        return 'm'.$mobile.'@otp.kavirpardaz.local';
    }

    private function otpKey(string $purpose, string $mobile): string
    {
        return 'auth_otp:'.$purpose.':'.$mobile;
    }

    private function verifiedKey(string $purpose, string $mobile): string
    {
        return 'auth_otp_ok:'.$purpose.':'.$mobile;
    }

    private function sendRateKey(string $purpose, string $mobile): string
    {
        return 'auth_otp_send:'.$purpose.':'.$mobile;
    }
}
