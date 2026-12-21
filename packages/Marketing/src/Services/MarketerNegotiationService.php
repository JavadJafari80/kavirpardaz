<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\Company;
use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\AuthOtpService;
use Packages\Customers\Services\LeadService;
use App\Services\Security\SensitiveIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketerNegotiationService
{
    public function __construct(
        private AuthOtpService $otp,
        private LeadService $leads,
        private MarketerCustomerService $customers,
    ) {}

    /**
     * @param  array<string, mixed>  $customerData
     * @param  array<string, mixed>  $negotiationData
     * @param  array<int, array<string, mixed>>  $companiesData
     * @param  array<int, int>  $existingCompanyIds
     */
    public function create(
        User $marketer,
        array $customerData,
        array $negotiationData,
        array $companiesData = [],
        array $existingCompanyIds = [],
    ): MarketerNegotiation {
        $this->customers->assertApprovedMarketer($marketer);

        if ($companiesData === [] && $existingCompanyIds === []) {
            throw ValidationException::withMessages([
                'companies' => 'حداقل یک شرکت برای مذاکره الزامی است.',
            ]);
        }

        return DB::transaction(function () use ($marketer, $customerData, $negotiationData, $companiesData, $existingCompanyIds) {
            $customer = $this->resolveOrCreateCustomer($marketer, $customerData);

            $negotiation = MarketerNegotiation::query()->create([
                'customer_id' => $customer->id,
                'marketer_user_id' => $marketer->id,
                'status' => $negotiationData['status'] ?? MarketerNegotiation::STATUS_NEW,
                'purchase_probability' => $negotiationData['purchase_probability'] ?? null,
                'estimated_amount' => $this->normalizeAmount($negotiationData['estimated_amount'] ?? null),
                'notes' => $negotiationData['notes'] ?? null,
                'negotiation_date' => $negotiationData['negotiation_date'] ?? now()->toDateString(),
                'interested_product_id' => $negotiationData['interested_product_id'] ?? null,
                'source' => Customer::SOURCE_MARKETER,
                'lead_id' => $customer->lead_id,
            ]);

            $companyIds = [];
            foreach ($existingCompanyIds as $companyId) {
                $company = Company::query()->findOrFail((int) $companyId);
                $this->assertCompanyReusableForMarketer($company, $marketer);
                $companyIds[] = $company->id;
            }

            foreach ($companiesData as $index => $row) {
                if (! is_array($row) || blank($row['name'] ?? null)) {
                    continue;
                }
                $company = $this->createOrReuseCompany($row, $marketer);
                $companyIds[] = $company->id;
            }

            $companyIds = array_values(array_unique($companyIds));
            if ($companyIds === []) {
                throw ValidationException::withMessages([
                    'companies' => 'حداقل یک شرکت معتبر وارد کنید.',
                ]);
            }

            $negotiation->companies()->sync($companyIds);

            // Keep legacy customer marketer ownership in sync for admin lists/back-compat.
            if ((int) $customer->marketer_user_id !== (int) $marketer->id) {
                $customer->update(['marketer_user_id' => $marketer->id, 'source' => Customer::SOURCE_MARKETER]);
            }

            ActivityLogger::log(
                'marketer.negotiation_created',
                'ثبت مذاکره بازاریاب',
                'marketer',
                $negotiation,
                ['marketer_user_id' => $marketer->id, 'company_ids' => $companyIds]
            );

            return $negotiation->fresh(['customer', 'companies']);
        });
    }

    /**
     * @param  array<string, mixed>  $negotiationData
     * @param  array<int, array<string, mixed>>  $companiesData
     * @param  array<int, int>  $existingCompanyIds
     */
    public function update(
        MarketerNegotiation $negotiation,
        User $marketer,
        array $negotiationData,
        array $customerData = [],
        array $companiesData = [],
        array $existingCompanyIds = [],
        bool $replaceCompanies = false,
    ): MarketerNegotiation {
        $this->assertOwns($negotiation, $marketer);
        $this->assertEditable($negotiation);

        return DB::transaction(function () use ($negotiation, $marketer, $negotiationData, $customerData, $companiesData, $existingCompanyIds, $replaceCompanies) {
            if ($customerData !== []) {
                $this->customers->updateOwned($negotiation->customer, $marketer, $customerData);
            }

            $negotiation->fill([
                'status' => $negotiationData['status'] ?? $negotiation->status,
                'purchase_probability' => array_key_exists('purchase_probability', $negotiationData)
                    ? $negotiationData['purchase_probability']
                    : $negotiation->purchase_probability,
                'estimated_amount' => array_key_exists('estimated_amount', $negotiationData)
                    ? $this->normalizeAmount($negotiationData['estimated_amount'])
                    : $negotiation->estimated_amount,
                'notes' => array_key_exists('notes', $negotiationData)
                    ? $negotiationData['notes']
                    : $negotiation->notes,
                'negotiation_date' => array_key_exists('negotiation_date', $negotiationData)
                    ? $negotiationData['negotiation_date']
                    : $negotiation->negotiation_date,
                'interested_product_id' => array_key_exists('interested_product_id', $negotiationData)
                    ? $negotiationData['interested_product_id']
                    : $negotiation->interested_product_id,
            ])->save();

            if ($replaceCompanies || $companiesData !== [] || $existingCompanyIds !== []) {
                $companyIds = [];
                foreach ($existingCompanyIds as $companyId) {
                    $company = Company::query()->findOrFail((int) $companyId);
                    $this->assertCompanyReusableForMarketer($company, $marketer);
                    $companyIds[] = $company->id;
                }
                foreach ($companiesData as $row) {
                    if (! is_array($row) || blank($row['name'] ?? null)) {
                        continue;
                    }
                    $companyIds[] = $this->createOrReuseCompany($row, $marketer)->id;
                }
                if ($replaceCompanies && $companyIds !== []) {
                    $negotiation->companies()->sync(array_values(array_unique($companyIds)));
                } elseif ($companyIds !== []) {
                    $negotiation->companies()->syncWithoutDetaching(array_values(array_unique($companyIds)));
                }
            }

            return $negotiation->fresh(['customer', 'companies']);
        });
    }

    public function attachCompany(MarketerNegotiation $negotiation, User $marketer, array $companyData): Company
    {
        $this->assertOwns($negotiation, $marketer);
        $this->assertEditable($negotiation);

        return DB::transaction(function () use ($negotiation, $marketer, $companyData) {
            $company = $this->createOrReuseCompany($companyData, $marketer);
            $negotiation->companies()->syncWithoutDetaching([$company->id]);

            return $company;
        });
    }

    public function attachExistingCompany(MarketerNegotiation $negotiation, User $marketer, int $companyId): Company
    {
        $this->assertOwns($negotiation, $marketer);
        $this->assertEditable($negotiation);
        $company = Company::query()->findOrFail($companyId);
        $this->assertCompanyReusableForMarketer($company, $marketer);
        $negotiation->companies()->syncWithoutDetaching([$company->id]);

        return $company;
    }

    public function assertOwns(MarketerNegotiation $negotiation, User $marketer): void
    {
        $this->customers->assertApprovedMarketer($marketer);
        if ((int) $negotiation->marketer_user_id !== (int) $marketer->id) {
            abort(403, 'دسترسی به این مذاکره مجاز نیست.');
        }
    }

    public function assertEditable(MarketerNegotiation $negotiation): void
    {
        if (! $negotiation->canMarketerEdit()) {
            throw ValidationException::withMessages([
                'negotiation' => 'پس از ارسال سفارش برای مدیر، امکان ویرایش این مذاکره وجود ندارد.',
            ]);
        }
    }

    public function assertCompanyBelongs(MarketerNegotiation $negotiation, Company $company): void
    {
        if (! $negotiation->hasCompany((int) $company->id)) {
            throw ValidationException::withMessages([
                'company_id' => 'شرکت انتخاب‌شده متعلق به این مذاکره نیست.',
            ]);
        }
    }

    /**
     * Companies previously used by this marketer (via their negotiations).
     *
     * @return \Illuminate\Support\Collection<int, Company>
     */
    public function reusableCompaniesFor(User $marketer)
    {
        return Company::query()
            ->whereHas('negotiations', fn ($q) => $q->where('marketer_user_id', $marketer->id))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveOrCreateCustomer(User $marketer, array $data): Customer
    {
        $mobile = isset($data['mobile']) && $data['mobile'] !== ''
            ? $this->otp->normalize((string) $data['mobile'])
            : null;

        if (isset($data['mobile']) && $data['mobile'] !== '' && $mobile === null) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل معتبر نیست.']);
        }

        $nationalId = $this->digitsOrNull($data['national_id'] ?? null);

        if (! empty($data['customer_id'])) {
            $customer = Customer::query()->findOrFail((int) $data['customer_id']);
            if ($customer->marketer_user_id && (int) $customer->marketer_user_id !== (int) $marketer->id) {
                abort(403, 'این مشتری متعلق به بازاریاب دیگری است.');
            }

            return $customer;
        }

        // Reuse existing person owned by this marketer when mobile/national matches.
        $existing = null;
        if ($mobile || $nationalId) {
            $existing = Customer::query()
                ->where('marketer_user_id', $marketer->id)
                ->where(function ($q) use ($mobile, $nationalId) {
                    if ($mobile) {
                        $q->orWhere('mobile', $mobile);
                    }
                    if ($nationalId) {
                        $hash = SensitiveIdentity::hash($nationalId);
                        $q->orWhere('national_id_hash', $hash)->orWhere('national_id', $nationalId);
                    }
                })
                ->first();
        }

        if ($existing) {
            return $existing;
        }

        return $this->customers->createForMarketer($marketer, [
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'mobile' => $mobile ?? '',
            'national_id' => $nationalId,
            'address' => $data['address'] ?? null,
            'purchase_probability' => $data['purchase_probability'] ?? null,
            'estimated_amount' => $data['estimated_amount'] ?? null,
            'negotiation_notes' => $data['notes'] ?? null,
            'negotiation_date' => $data['negotiation_date'] ?? null,
            'negotiation_status' => $data['status'] ?? Customer::NEGOTIATION_NEW,
            'interested_product_id' => $data['interested_product_id'] ?? null,
        ], false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createOrReuseCompany(array $data, User $marketer): Company
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['companies' => 'نام شرکت الزامی است.']);
        }

        $nationalId = $this->digitsOrNull($data['company_national_id'] ?? null);
        $economic = $this->digitsOrNull($data['economic_code'] ?? null);

        if ($nationalId) {
            $hash = SensitiveIdentity::hash($nationalId);
            $existing = Company::query()->where('company_national_id_hash', $hash)->first();
            if ($existing) {
                $this->assertCompanyReusableForMarketer($existing, $marketer);

                return $existing;
            }
        }

        return Company::query()->create([
            'name' => $name,
            'company_national_id' => $nationalId,
            'registration_code' => $data['registration_code'] ?? null,
            'economic_code' => $economic,
            'address' => $data['address'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
        ]);
    }

    private function assertCompanyReusableForMarketer(Company $company, User $marketer): void
    {
        $usedByOther = $company->negotiations()
            ->where('marketer_user_id', '!=', $marketer->id)
            ->exists();

        if ($usedByOther) {
            throw ValidationException::withMessages([
                'companies' => 'این شرکت قبلاً در مذاکره بازاریاب دیگری ثبت شده است.',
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

    private function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = $this->latinDigits((string) $value);
        $normalized = str_replace([',', '٬', ' ', '،'], '', $normalized);

        if ($normalized === '' || ! is_numeric($normalized) || (float) $normalized < 0) {
            throw ValidationException::withMessages([
                'estimated_amount' => 'مبلغ احتمالی باید یک عدد معتبر باشد.',
            ]);
        }

        return $normalized;
    }

    private function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
