<?php

namespace Packages\Marketing\Services;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\CustomerOwnershipTransfer;
use Packages\Customers\Models\Lead;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\AuthOtpService;
use Packages\Customers\Services\LeadService;
use App\Services\Security\SensitiveIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketerCustomerService
{
    public function __construct(
        private AuthOtpService $otp,
        private LeadService $leads,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForMarketer(User $marketer, array $data, bool $syncNegotiation = true): Customer
    {
        $this->assertApprovedMarketer($marketer);

        $mobile = isset($data['mobile']) && $data['mobile'] !== ''
            ? $this->otp->normalize((string) $data['mobile'])
            : null;

        if (isset($data['mobile']) && $data['mobile'] !== '' && $mobile === null) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل معتبر نیست.']);
        }

        $nationalId = $this->digitsOrNull($data['national_id'] ?? null);
        $companyNationalId = $this->digitsOrNull($data['company_national_id'] ?? null);
        $economicCode = $this->digitsOrNull($data['economic_code'] ?? null);

        $probability = isset($data['purchase_probability']) ? (int) $data['purchase_probability'] : null;
        if ($probability !== null && ($probability < 0 || $probability > 100)) {
            throw ValidationException::withMessages([
                'purchase_probability' => 'درصد احتمال خرید باید بین ۰ تا ۱۰۰ باشد.',
            ]);
        }

        $estimated = isset($data['estimated_amount']) && $data['estimated_amount'] !== ''
            ? (string) $data['estimated_amount']
            : null;
        if ($estimated !== null && bccomp($estimated, '0', 2) < 0) {
            throw ValidationException::withMessages([
                'estimated_amount' => 'مبلغ احتمالی نمی‌تواند منفی باشد.',
            ]);
        }

        return DB::transaction(function () use ($marketer, $data, $mobile, $nationalId, $companyNationalId, $economicCode, $probability, $estimated, $syncNegotiation) {
            $this->assertNotDuplicate($mobile, $nationalId, $companyNationalId, $economicCode);

            $first = trim((string) ($data['first_name'] ?? ''));
            $last = trim((string) ($data['last_name'] ?? ''));
            $fullName = trim($first.' '.$last);
            if ($fullName === '') {
                $fullName = trim((string) ($data['full_name'] ?? ''));
            }
            if ($fullName === '') {
                throw ValidationException::withMessages([
                    'first_name' => 'نام مشتری الزامی است.',
                ]);
            }

            $lead = null;
            if ($mobile) {
                $lead = $this->leads->create([
                    'full_name' => $fullName,
                    'mobile' => $mobile,
                    'company_name' => $data['company_name'] ?? null,
                    'source' => Lead::SOURCE_MANUAL,
                    'status' => Lead::STATUS_NEW,
                    'product_id' => $data['interested_product_id'] ?? null,
                    'internal_notes' => 'ثبت از پنل بازاریاب #'.$marketer->id,
                    'assigned_user_id' => null,
                ]);
            }

            $customer = Customer::query()->create([
                'full_name' => $fullName,
                'first_name' => $first ?: null,
                'last_name' => $last ?: null,
                'company_name' => $data['company_name'] ?? null,
                'mobile' => $mobile,
                'national_id' => $nationalId,
                'company_national_id' => $companyNationalId,
                'registration_code' => $data['registration_code'] ?? null,
                'economic_code' => $economicCode,
                'type' => ! empty($data['company_name']) ? Customer::TYPE_COMPANY : Customer::TYPE_INDIVIDUAL,
                'address' => $data['address'] ?? null,
                'company_address' => $data['company_address'] ?? null,
                'company_postal_code' => $data['company_postal_code'] ?? null,
                'marketer_user_id' => $marketer->id,
                'status' => Customer::STATUS_ACTIVE,
                'purchase_probability' => $probability,
                'estimated_amount' => $estimated,
                'negotiation_notes' => $data['negotiation_notes'] ?? null,
                'negotiation_date' => $data['negotiation_date'] ?? now()->toDateString(),
                'negotiation_status' => $data['negotiation_status'] ?? Customer::NEGOTIATION_NEW,
                'interested_product_id' => $data['interested_product_id'] ?? null,
                'source' => Customer::SOURCE_MARKETER,
                'lead_id' => $lead?->id,
            ]);

            $negotiationId = null;

            if ($syncNegotiation) {
                // Dual-write: keep new negotiation/company model in sync for legacy callers.
                $negotiation = \Packages\Marketing\Models\MarketerNegotiation::query()->create([
                    'customer_id' => $customer->id,
                    'marketer_user_id' => $marketer->id,
                    'status' => $customer->negotiation_status ?: \Packages\Marketing\Models\MarketerNegotiation::STATUS_NEW,
                    'purchase_probability' => $probability,
                    'estimated_amount' => $estimated,
                    'notes' => $data['negotiation_notes'] ?? null,
                    'negotiation_date' => $data['negotiation_date'] ?? now()->toDateString(),
                    'interested_product_id' => $data['interested_product_id'] ?? null,
                    'source' => Customer::SOURCE_MARKETER,
                    'lead_id' => $lead?->id,
                ]);
                $negotiationId = $negotiation->id;

                $hasCompany = filled($data['company_name'] ?? null)
                    || filled($companyNationalId)
                    || filled($economicCode)
                    || filled($data['registration_code'] ?? null)
                    || filled($data['company_address'] ?? null);

                if ($hasCompany) {
                    $company = \Packages\Marketing\Models\Company::query()->create([
                        'name' => (string) ($data['company_name'] ?? ('شرکت '.$fullName)),
                        'company_national_id' => $companyNationalId,
                        'registration_code' => $data['registration_code'] ?? null,
                        'economic_code' => $economicCode,
                        'address' => $data['company_address'] ?? null,
                        'postal_code' => $data['company_postal_code'] ?? null,
                    ]);
                    $negotiation->companies()->attach($company->id);
                } else {
                    // Ensure at least one placeholder company so order drafts remain possible.
                    $company = \Packages\Marketing\Models\Company::query()->create([
                        'name' => 'شرکت پیش‌فرض '.$fullName,
                    ]);
                    $negotiation->companies()->attach($company->id);
                }
            }

            ActivityLogger::log(
                'marketer.customer_created',
                'ثبت مشتری توسط بازاریاب',
                'marketer',
                $customer,
                ['marketer_user_id' => $marketer->id, 'negotiation_id' => $negotiationId]
            );

            return $customer;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateOwned(Customer $customer, User $marketer, array $data): Customer
    {
        $this->assertOwns($customer, $marketer);

        $probability = array_key_exists('purchase_probability', $data)
            ? (int) $data['purchase_probability']
            : $customer->purchase_probability;
        if ($probability !== null && ($probability < 0 || $probability > 100)) {
            throw ValidationException::withMessages([
                'purchase_probability' => 'درصد احتمال خرید باید بین ۰ تا ۱۰۰ باشد.',
            ]);
        }

        $first = trim((string) ($data['first_name'] ?? $customer->first_name));
        $last = trim((string) ($data['last_name'] ?? $customer->last_name));
        $fullName = trim($first.' '.$last) ?: $customer->full_name;

        $customer->fill([
            'first_name' => $first ?: null,
            'last_name' => $last ?: null,
            'full_name' => $fullName,
            'company_name' => $data['company_name'] ?? $customer->company_name,
            'address' => $data['address'] ?? $customer->address,
            'company_address' => $data['company_address'] ?? $customer->company_address,
            'company_postal_code' => $data['company_postal_code'] ?? $customer->company_postal_code,
            'registration_code' => $data['registration_code'] ?? $customer->registration_code,
            'purchase_probability' => $probability,
            'estimated_amount' => $data['estimated_amount'] ?? $customer->estimated_amount,
            'negotiation_notes' => $data['negotiation_notes'] ?? $customer->negotiation_notes,
            'negotiation_date' => $data['negotiation_date'] ?? $customer->negotiation_date,
            'negotiation_status' => $data['negotiation_status'] ?? $customer->negotiation_status,
            'interested_product_id' => $data['interested_product_id'] ?? $customer->interested_product_id,
        ])->save();

        return $customer->fresh();
    }

    public function transferOwnership(Customer $customer, ?User $toMarketer, User $admin, string $reason): Customer
    {
        if (! $admin->isAdmin()) {
            abort(403);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل تغییر مالکیت الزامی است.']);
        }

        return DB::transaction(function () use ($customer, $toMarketer, $admin, $reason) {
            /** @var Customer $locked */
            $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $fromId = $locked->marketer_user_id;

            CustomerOwnershipTransfer::query()->create([
                'customer_id' => $locked->id,
                'from_marketer_user_id' => $fromId,
                'to_marketer_user_id' => $toMarketer?->id,
                'changed_by' => $admin->id,
                'reason' => $reason,
            ]);

            $locked->update(['marketer_user_id' => $toMarketer?->id]);

            \Packages\Marketing\Models\MarketerNegotiation::query()
                ->where('customer_id', $locked->id)
                ->update(['marketer_user_id' => $toMarketer?->id]);

            ActivityLogger::log(
                'marketer.ownership_transfer',
                'تغییر مالکیت مشتری بازاریابی',
                'marketer',
                $locked,
                [
                    'from' => $fromId,
                    'to' => $toMarketer?->id,
                    'reason' => $reason,
                    'admin_id' => $admin->id,
                ]
            );

            return $locked->fresh();
        });
    }

    public function assertOwns(Customer $customer, User $marketer): void
    {
        if ((int) $customer->marketer_user_id !== (int) $marketer->id) {
            abort(403, 'دسترسی به این مشتری مجاز نیست.');
        }
    }

    public function assertApprovedMarketer(User $user): MarketerProfile
    {
        $profile = $user->marketerProfile;
        if (! $profile || ! $profile->isApproved()) {
            abort(403, 'حساب بازاریابی شما فعال نیست.');
        }

        return $profile;
    }

    private function assertNotDuplicate(?string $mobile, ?string $nationalId, ?string $companyNationalId, ?string $economicCode): void
    {
        if (! $mobile && ! $nationalId && ! $companyNationalId && ! $economicCode) {
            return;
        }

        $nationalHash = SensitiveIdentity::hash($nationalId);
        $companyHash = SensitiveIdentity::hash($companyNationalId);
        $economicHash = SensitiveIdentity::hash($economicCode);

        $query = Customer::query()->where(function ($q) use ($mobile, $nationalId, $companyNationalId, $economicCode, $nationalHash, $companyHash, $economicHash) {
            if ($mobile) {
                $q->orWhere('mobile', $mobile);
            }
            if ($nationalHash) {
                $q->orWhere('national_id_hash', $nationalHash);
                // fallback for rows not yet backfilled
                $q->orWhere('national_id', $nationalId);
            }
            if ($companyHash) {
                $q->orWhere('company_national_id_hash', $companyHash)
                    ->orWhere('company_national_id', $companyNationalId);
            }
            if ($economicHash) {
                $q->orWhere('economic_code_hash', $economicHash)
                    ->orWhere('economic_code', $economicCode);
            }
        });

        if ($query->lockForUpdate()->exists()) {
            throw ValidationException::withMessages([
                'mobile' => 'این مشتری قبلاً در سیستم ثبت شده است و امکان ثبت مجدد وجود ندارد.',
            ]);
        }
    }

    private function digitsOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }
}
