<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerApplicationNote;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerContractAcceptance;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserRole;
use App\Services\ActivityLogger;
use App\Services\Auth\AuthOtpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketerRegistrationService
{
    public const PURPOSE = 'marketer_register';

    public function __construct(private AuthOtpService $otp) {}

    public function sendOtp(string $rawMobile): string
    {
        $mobile = $this->otp->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages([
                'phone' => 'شماره موبایل معتبر نیست (نمونه: ۰۹۱۲۱۲۳۴۵۶۷).',
            ]);
        }

        $user = User::query()->where('phone', $mobile)->first();
        if ($user?->marketerProfile) {
            throw ValidationException::withMessages([
                'phone' => 'برای این شماره قبلاً درخواست همکاری ثبت شده است.',
            ]);
        }

        return $this->sendDedicatedOtp($mobile);
    }

    public function verifyOtp(string $rawMobile, string $code): string
    {
        return $this->otp->verifyCode(self::PURPOSE, $rawMobile, $code);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(string $rawMobile, string $otpCode, array $data): MarketerProfile
    {
        $mobile = $this->otp->normalize($rawMobile);
        if ($mobile === null) {
            throw ValidationException::withMessages(['phone' => 'شماره موبایل معتبر نیست.']);
        }

        if (! Cache::get('auth_otp_ok:'.self::PURPOSE.':'.$mobile)) {
            $this->otp->verifyCode(self::PURPOSE, $rawMobile, $otpCode);
        }

        if (empty($data['terms_accepted'])) {
            throw ValidationException::withMessages([
                'terms_accepted' => 'پذیرش قوانین همکاری الزامی است.',
            ]);
        }

        return DB::transaction(function () use ($mobile, $data) {
            $user = User::query()->where('phone', $mobile)->lockForUpdate()->first();

            if ($user?->marketerProfile) {
                throw ValidationException::withMessages([
                    'phone' => 'برای این شماره قبلاً درخواست همکاری ثبت شده است.',
                ]);
            }

            if (! $user) {
                $user = User::query()->create([
                    'name' => trim((string) $data['name']),
                    'last_name' => trim((string) ($data['last_name'] ?? '')),
                    'phone' => $mobile,
                    'national_id' => $data['national_id'] ?? null,
                    'city' => $data['city'] ?? null,
                    'address' => $data['address'] ?? null,
                    'email' => 'm'.$mobile.'@otp.kavirpardaz.local',
                    'password' => Hash::make(Str::random(40)),
                    'email_verified_at' => now(),
                ]);
            } else {
                $user->fill([
                    'name' => trim((string) ($data['name'] ?: $user->name)),
                    'last_name' => trim((string) ($data['last_name'] ?? $user->last_name)),
                    'national_id' => $data['national_id'] ?? $user->national_id,
                    'city' => $data['city'] ?? $user->city,
                    'address' => $data['address'] ?? $user->address,
                ])->save();
            }

            $marketerRole = Role::query()->where('role_type', 'marketer')->first();
            if ($marketerRole && ! $user->roles()->where('roles.id', $marketerRole->id)->exists()) {
                UserRole::query()->create([
                    'user_id' => $user->id,
                    'role_id' => $marketerRole->id,
                ]);
            }

            $profile = MarketerProfile::query()->create([
                'user_id' => $user->id,
                'status' => MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
                'national_id' => $data['national_id'] ?? null,
                'father_name' => $data['father_name'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'marketing_experience' => $data['marketing_experience'] ?? null,
                'iban' => isset($data['iban']) ? strtoupper(preg_replace('/\s+/', '', (string) $data['iban'])) : null,
                'iban_ownership_confirmed' => ! empty($data['iban_ownership_confirmed']),
                'iban_ownership_confirmed_at' => ! empty($data['iban_ownership_confirmed']) ? now() : null,
                'terms_accepted' => false,
                'terms_accepted_at' => null,
            ]);

            Cache::forget('auth_otp_ok:'.self::PURPOSE.':'.$mobile);

            ActivityLogger::log(
                'marketer.register',
                'ثبت درخواست همکاری در فروش',
                'marketer',
                $profile,
                ['user_id' => $user->id]
            );

            auth()->login($user, true);
            if (request()->hasSession()) {
                request()->session()->regenerate();
            }

            return $profile;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function applyAuthenticated(User $user, array $data): MarketerProfile
    {
        if ($user->marketerProfile) {
            throw ValidationException::withMessages([
                'terms_accepted' => 'برای این حساب قبلاً درخواست همکاری ثبت شده است.',
            ]);
        }

        if (empty($data['terms_accepted'])) {
            throw ValidationException::withMessages([
                'terms_accepted' => 'پذیرش قوانین همکاری الزامی است.',
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            /** @var User $locked */
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->marketerProfile) {
                throw ValidationException::withMessages([
                    'terms_accepted' => 'برای این حساب قبلاً درخواست همکاری ثبت شده است.',
                ]);
            }

            $locked->fill([
                'name' => trim((string) ($data['name'] ?: $locked->name)),
                'last_name' => trim((string) ($data['last_name'] ?? $locked->last_name)),
                'national_id' => $data['national_id'] ?? $locked->national_id,
                'city' => $data['city'] ?? $locked->city,
                'address' => $data['address'] ?? $locked->address,
            ])->save();

            $marketerRole = Role::query()->where('role_type', 'marketer')->first();
            if ($marketerRole && ! $locked->roles()->where('roles.id', $marketerRole->id)->exists()) {
                UserRole::query()->create([
                    'user_id' => $locked->id,
                    'role_id' => $marketerRole->id,
                ]);
            }

            $profile = MarketerProfile::query()->create([
                'user_id' => $locked->id,
                'status' => MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
                'national_id' => $data['national_id'] ?? null,
                'father_name' => $data['father_name'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'marketing_experience' => $data['marketing_experience'] ?? null,
                'iban' => isset($data['iban']) ? strtoupper(preg_replace('/\s+/', '', (string) $data['iban'])) : null,
                'iban_ownership_confirmed' => ! empty($data['iban_ownership_confirmed']),
                'iban_ownership_confirmed_at' => ! empty($data['iban_ownership_confirmed']) ? now() : null,
                'terms_accepted' => false,
                'terms_accepted_at' => null,
            ]);

            ActivityLogger::log(
                'marketer.register',
                'ثبت درخواست همکاری در فروش (کاربر واردشده)',
                'marketer',
                $profile,
                ['user_id' => $locked->id]
            );

            return $profile;
        });
    }

    public function approve(MarketerProfile $profile, User $actor): MarketerProfile
    {
        $this->assertAdminActor($actor);

        return DB::transaction(function () use ($profile, $actor) {
            /** @var MarketerProfile $locked */
            $locked = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MarketerProfile::STATUS_APPROVED) {
                return $locked;
            }

            if ($locked->status !== MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'فعال‌سازی فقط پس از پذیرش قرارداد نهایی توسط بازاریاب و در وضعیت «در انتظار تأیید نهایی مدیر» مجاز است.',
                ]);
            }

            if (! $this->hasValidFinalContractAcceptance($locked)) {
                throw ValidationException::withMessages([
                    'contract' => 'پذیرش معتبر قرارداد نهایی یافت نشد؛ فعال‌سازی ممکن نیست.',
                ]);
            }

            return $this->changeStatus($locked, MarketerProfile::STATUS_APPROVED, $actor, null);
        });
    }

    public function reject(MarketerProfile $profile, User $actor, string $reason): MarketerProfile
    {
        $this->assertAdminActor($actor);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل رد الزامی است.']);
        }

        return DB::transaction(function () use ($profile, $actor, $reason) {
            /** @var MarketerProfile $locked */
            $locked = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === MarketerProfile::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'برای حساب فعال از تعلیق استفاده کنید؛ رد مستقیم مجاز نیست.',
                ]);
            }

            return $this->changeStatus($locked, MarketerProfile::STATUS_REJECTED, $actor, $reason);
        });
    }

    public function suspend(MarketerProfile $profile, User $actor, string $reason): MarketerProfile
    {
        $this->assertAdminActor($actor);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل تعلیق الزامی است.']);
        }

        return DB::transaction(function () use ($profile, $actor, $reason) {
            /** @var MarketerProfile $locked */
            $locked = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== MarketerProfile::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'فقط حساب فعال قابل تعلیق است.',
                ]);
            }

            return $this->changeStatus($locked, MarketerProfile::STATUS_SUSPENDED, $actor, $reason);
        });
    }

    /**
     * Re-activate suspended marketers who already completed final contract acceptance.
     * Rejected/pre-contract marketers are returned to the contract workflow instead of approved.
     */
    public function reactivate(MarketerProfile $profile, User $actor): MarketerProfile
    {
        $this->assertAdminActor($actor);

        return DB::transaction(function () use ($profile, $actor) {
            /** @var MarketerProfile $locked */
            $locked = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === MarketerProfile::STATUS_APPROVED) {
                return $locked;
            }

            if (! in_array($locked->status, [MarketerProfile::STATUS_SUSPENDED, MarketerProfile::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'فقط حساب ردشده یا تعلیق‌شده قابل بازفعال‌سازی/بازگشت به فرآیند است.',
                ]);
            }

            if ($locked->status === MarketerProfile::STATUS_SUSPENDED && $this->hasValidFinalContractAcceptance($locked)) {
                return $this->changeStatus($locked, MarketerProfile::STATUS_APPROVED, $actor, null);
            }

            // Rejected (or suspended without valid final acceptance): never jump to approved.
            $target = $this->resolveContractReentryStatus($locked);
            $updated = $this->changeStatus(
                $locked,
                $target,
                $actor,
                'بازگشت به فرآیند قرارداد؛ فعال‌سازی بدون پذیرش معتبر قرارداد نهایی انجام نشد.'
            );

            MarketerApplicationNote::query()->create([
                'marketer_profile_id' => $updated->id,
                'created_by' => $actor->id,
                'type' => MarketerApplicationNote::TYPE_STATUS_CHANGE,
                'body' => 'درخواست بازفعال‌سازی مستقیم رد شد و وضعیت به «'.$updated->statusLabel().'» بازگشت. تکمیل/پذیرش قرارداد الزامی است.',
            ]);

            return $updated;
        });
    }

    public function setWorkflowStatus(MarketerProfile $profile, string $status, User $actor, ?string $note = null): MarketerProfile
    {
        $this->assertAdminActor($actor);

        if (! array_key_exists($status, MarketerProfile::STATUSES)) {
            throw ValidationException::withMessages(['status' => 'وضعیت نامعتبر است.']);
        }

        if ($status === MarketerProfile::STATUS_APPROVED) {
            return $this->approve($profile, $actor);
        }

        if ($status === MarketerProfile::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'وضعیت قدیمی pending قابل تنظیم دستی نیست.',
            ]);
        }

        return DB::transaction(function () use ($profile, $status, $actor, $note) {
            /** @var MarketerProfile $locked */
            $locked = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $updated = $this->changeStatus($locked, $status, $actor, $note);

            if ($note) {
                MarketerApplicationNote::query()->create([
                    'marketer_profile_id' => $profile->id,
                    'created_by' => $actor->id,
                    'type' => MarketerApplicationNote::TYPE_STATUS_CHANGE,
                    'body' => $note,
                ]);
            }

            return $updated;
        });
    }

    public function hasValidFinalContractAcceptance(MarketerProfile $profile): bool
    {
        if (! $profile->final_contract_accepted_at) {
            return false;
        }

        $contract = MarketerContract::query()
            ->where('marketer_profile_id', $profile->id)
            ->where('type', MarketerContract::TYPE_FINAL)
            ->where('status', MarketerContract::STATUS_ACCEPTED)
            ->orderByDesc('id')
            ->first();

        if (! $contract) {
            return false;
        }

        return MarketerContractAcceptance::query()
            ->where('marketer_contract_id', $contract->id)
            ->where('marketer_user_id', $profile->user_id)
            ->where('contract_type', MarketerContract::TYPE_FINAL)
            ->exists();
    }

    private function resolveContractReentryStatus(MarketerProfile $profile): string
    {
        if ($profile->final_contract_accepted_at && ! $this->hasValidFinalContractAcceptance($profile)) {
            return MarketerProfile::STATUS_NEGOTIATING;
        }

        if ($profile->general_contract_accepted_at || $profile->terms_accepted) {
            return MarketerProfile::STATUS_AWAITING_CONTACT;
        }

        return MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING;
    }

    private function assertAdminActor(User $actor): void
    {
        if (! $actor->isAdmin()) {
            abort(403, 'فقط مدیر مجاز مجاز به انجام این عملیات است.');
        }
    }

    private function changeStatus(MarketerProfile $profile, string $status, User $actor, ?string $reason): MarketerProfile
    {
        $profile->update([
            'status' => $status,
            'status_reason' => $reason,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        ActivityLogger::log(
            'marketer.status_'.$status,
            'تغییر وضعیت بازاریاب به '.$status,
            'marketer',
            $profile,
            ['reason' => $reason, 'actor_id' => $actor->id]
        );

        UserNotification::query()->create([
            'user_id' => $profile->user_id,
            'title' => 'وضعیت همکاری در فروش',
            'message' => 'وضعیت حساب بازاریابی شما: '.(MarketerProfile::STATUSES[$status] ?? $status),
            'type' => 'marketer_status',
            'is_read' => false,
        ]);

        return $profile->fresh();
    }

    private function sendDedicatedOtp(string $mobile): string
    {
        $sendKey = 'auth_otp_send:'.self::PURPOSE.':'.$mobile;
        $sends = (int) Cache::get($sendKey, 0);
        if ($sends >= AuthOtpService::MAX_SENDS_PER_HOUR) {
            throw ValidationException::withMessages([
                'phone' => 'تعداد درخواست کد بیش از حد مجاز است. کمی بعد تلاش کنید.',
            ]);
        }

        $code = app()->runningUnitTests() || (app()->environment('local') && config('auth.otp.bypass_sms', true))
            ? (string) (config('auth.otp.local_code') ?: '123456')
            : (string) random_int(100000, 999999);

        if (app()->runningUnitTests()) {
            $code = '123456';
        }

        Cache::put('auth_otp:'.self::PURPOSE.':'.$mobile, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'mobile' => $mobile,
            'purpose' => self::PURPOSE,
        ], AuthOtpService::TTL_SECONDS);

        Cache::put($sendKey, $sends + 1, now()->addHour());

        if (app()->runningUnitTests() || (app()->environment('local') && config('auth.otp.bypass_sms', true))) {
            return $mobile;
        }

        app(\App\Services\Sms\SmsPatternDispatcher::class)->send(
            'auth.register_otp',
            $mobile,
            ['CODE' => $code],
            ['dedupe_key' => 'auth_otp:'.self::PURPOSE.':'.$mobile, 'dedupe_seconds' => 30]
        );

        return $mobile;
    }
}
