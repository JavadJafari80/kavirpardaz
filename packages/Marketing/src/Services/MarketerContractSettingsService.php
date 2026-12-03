<?php

namespace Packages\Marketing\Services;

use Packages\Settings\Helpers\SettingsHelper;
use App\Services\ActivityLogger;
use App\Services\Security\SensitiveIdentity;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MarketerContractSettingsService
{
    public const KEYS = [
        'company_name' => 'marketer_contract.company_name',
        'registration_number' => 'marketer_contract.registration_number',
        'national_id' => 'marketer_contract.national_id',
        'representative_name' => 'marketer_contract.representative_name',
        'representative_title' => 'marketer_contract.representative_title',
        'address' => 'marketer_contract.address',
        'phone' => 'marketer_contract.phone',
        'settlement_terms' => 'marketer_contract.settlement_terms',
    ];

    /**
     * @return array{
     *   company_name: string,
     *   registration_number: string,
     *   national_id: string,
     *   representative_name: string,
     *   representative_title: string,
     *   address: string,
     *   phone: string,
     *   settlement_terms: string
     * }
     */
    public function company(): array
    {
        return [
            'company_name' => (string) SettingsHelper::get(self::KEYS['company_name'], 'شرکت کویر پرداز ارگ'),
            'registration_number' => (string) SettingsHelper::get(self::KEYS['registration_number'], ''),
            'national_id' => (string) SettingsHelper::get(self::KEYS['national_id'], ''),
            'representative_name' => (string) SettingsHelper::get(self::KEYS['representative_name'], ''),
            'representative_title' => (string) SettingsHelper::get(self::KEYS['representative_title'], ''),
            'address' => (string) SettingsHelper::get(self::KEYS['address'], ''),
            'phone' => (string) SettingsHelper::get(self::KEYS['phone'], ''),
            'settlement_terms' => (string) SettingsHelper::get(
                self::KEYS['settlement_terms'],
                'پرداخت پورسانت مطابق نرخ‌های توافق‌شده در پیوست اختصاصی و پس از تأیید نهایی سفارش انجام می‌شود.'
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function saveCompany(array $data, $actor = null): array
    {
        $validator = Validator::make($data, [
            'company_name' => 'required|string|max:200',
            'registration_number' => 'required|string|max:50',
            'national_id' => 'required|string|max:20',
            'representative_name' => 'required|string|max:150',
            'representative_title' => 'required|string|max:100',
            'address' => 'required|string|max:1000',
            'phone' => 'required|string|max:30',
            'settlement_terms' => 'nullable|string|max:5000',
        ], [
            'required' => 'فیلد :attribute الزامی است.',
        ], [
            'company_name' => 'نام رسمی شرکت',
            'registration_number' => 'شماره ثبت',
            'national_id' => 'شناسه ملی',
            'representative_name' => 'نام نماینده قانونی',
            'representative_title' => 'سمت نماینده قانونی',
            'address' => 'نشانی رسمی شرکت',
            'phone' => 'شماره تماس شرکت',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $clean = $validator->validated();
        $clean['settlement_terms'] = (string) ($clean['settlement_terms'] ?? '');

        foreach ($clean as $field => $value) {
            SettingsHelper::set(self::KEYS[$field], trim((string) $value), 'string');
        }

        ActivityLogger::log(
            'marketer.contract_company_settings',
            'به‌روزرسانی مشخصات طرف اول قرارداد',
            'marketer',
            null,
            SensitiveIdentity::scrubLogProperties([
                'actor_id' => $actor?->id,
                'company_name' => $clean['company_name'],
            ])
        );

        return $this->company();
    }

    /**
     * @return array{complete: bool, missing: array<int, string>}
     */
    public function completeness(): array
    {
        $company = $this->company();
        $labels = [
            'company_name' => 'نام رسمی شرکت',
            'registration_number' => 'شماره ثبت',
            'national_id' => 'شناسه ملی',
            'representative_name' => 'نام نماینده قانونی',
            'representative_title' => 'سمت نماینده قانونی',
            'address' => 'نشانی رسمی شرکت',
            'phone' => 'شماره تماس شرکت',
        ];

        $missing = [];
        foreach ($labels as $key => $label) {
            if (trim((string) ($company[$key] ?? '')) === '') {
                $missing[] = $label;
            }
        }

        return [
            'complete' => $missing === [],
            'missing' => $missing,
        ];
    }

    public function isComplete(): bool
    {
        return $this->completeness()['complete'];
    }

    /**
     * Immutable snapshot for issued contracts.
     *
     * @return array<string, string>
     */
    public function snapshot(): array
    {
        return $this->company();
    }
}
