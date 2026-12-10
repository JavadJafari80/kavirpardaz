<?php

namespace Packages\Sales\Support;

use App\Support\IranIdentityValidator;
use Packages\Customers\Models\Customer;
use Illuminate\Validation\ValidationException;

class CheckoutBuyerValidator
{
    public const TYPE_INDIVIDUAL = Customer::TYPE_INDIVIDUAL;

    public const TYPE_COMPANY = Customer::TYPE_COMPANY;

    /**
     * @param  array<string, mixed>  $buyer
     * @return array{
     *   name: string,
     *   mobile: string,
     *   type: string,
     *   national_id: ?string,
     *   company: ?string,
     *   company_national_id: ?string,
     *   address: string,
     *   postal_code: string
     * }
     */
    public function validated(array $buyer): array
    {
        $name = trim((string) ($buyer['name'] ?? ''));
        $mobile = IranIdentityValidator::normalizeMobile((string) ($buyer['mobile'] ?? ''));
        $type = (string) ($buyer['type'] ?? self::TYPE_INDIVIDUAL);
        $address = trim((string) ($buyer['address'] ?? ''));
        $postalCode = IranIdentityValidator::normalizePostalCode((string) ($buyer['postal_code'] ?? ''));

        $errors = [];

        if ($name === '' || mb_strlen($name) < 3) {
            $errors['name'] = 'نام و نام خانوادگی را کامل وارد کنید.';
        }

        if ($mobile === null) {
            $errors['mobile'] = 'شماره موبایل معتبر نیست (مثال: ۰۹۱۲۳۴۵۶۷۸۹).';
        }

        if (! in_array($type, [self::TYPE_INDIVIDUAL, self::TYPE_COMPANY], true)) {
            $errors['type'] = 'نوع مشتری را انتخاب کنید.';
        }

        if ($address === '' || mb_strlen($address) < 10) {
            $errors['address'] = 'آدرس کامل محل سکونت یا محل فعالیت را وارد کنید.';
        }

        if ($postalCode === null) {
            $errors['postal_code'] = 'کد پستی باید دقیقاً ۱۰ رقم باشد.';
        }

        $nationalId = null;
        $company = null;
        $companyNationalId = null;

        if ($type === self::TYPE_INDIVIDUAL) {
            $nationalId = IranIdentityValidator::normalizeNationalId((string) ($buyer['national_id'] ?? ''));
            if ($nationalId === null || ! IranIdentityValidator::isValidNationalId($nationalId)) {
                $errors['national_id'] = 'کد ملی واردشده معتبر نیست.';
            }
        }

        if ($type === self::TYPE_COMPANY) {
            $company = trim((string) ($buyer['company'] ?? ''));
            if ($company === '' || mb_strlen($company) < 2) {
                $errors['company'] = 'نام شرکت را وارد کنید.';
            }

            $companyNationalId = IranIdentityValidator::normalizeCompanyNationalId((string) ($buyer['company_national_id'] ?? ''));
            if ($companyNationalId === null || ! IranIdentityValidator::isValidCompanyNationalId($companyNationalId)) {
                $errors['company_national_id'] = 'شناسه ملی شرکت معتبر نیست.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'name' => $name,
            'mobile' => $mobile,
            'type' => $type,
            'national_id' => $type === self::TYPE_INDIVIDUAL ? $nationalId : null,
            'company' => $type === self::TYPE_COMPANY ? $company : null,
            'company_national_id' => $type === self::TYPE_COMPANY ? $companyNationalId : null,
            'address' => $address,
            'postal_code' => $postalCode,
        ];
    }

    /**
     * Livewire / form validation rules for the identity step.
     *
     * @return array<string, mixed>
     */
    public static function livewireRules(string $customerType): array
    {
        $rules = [
            'buyerName' => 'required|string|min:3|max:120',
            'buyerMobile' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! IranIdentityValidator::isValidMobile((string) $value)) {
                        $fail('شماره موبایل معتبر نیست (مثال: ۰۹۱۲۳۴۵۶۷۸۹).');
                    }
                },
            ],
            'customerType' => 'required|in:'.self::TYPE_INDIVIDUAL.','.self::TYPE_COMPANY,
            'buyerAddress' => 'required|string|min:10|max:500',
            'buyerPostalCode' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! IranIdentityValidator::isValidPostalCode((string) $value)) {
                        $fail('کد پستی باید دقیقاً ۱۰ رقم باشد.');
                    }
                },
            ],
            'buyerNationalId' => 'nullable|string|max:20',
            'buyerCompany' => 'nullable|string|max:150',
            'buyerCompanyNationalId' => 'nullable|string|max:20',
        ];

        if ($customerType === self::TYPE_INDIVIDUAL) {
            $rules['buyerNationalId'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! IranIdentityValidator::isValidNationalId((string) $value)) {
                        $fail('کد ملی واردشده معتبر نیست.');
                    }
                },
            ];
        }

        if ($customerType === self::TYPE_COMPANY) {
            $rules['buyerCompany'] = 'required|string|min:2|max:150';
            $rules['buyerCompanyNationalId'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! IranIdentityValidator::isValidCompanyNationalId((string) $value)) {
                        $fail('شناسه ملی شرکت معتبر نیست.');
                    }
                },
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function livewireMessages(): array
    {
        return [
            'buyerName.required' => 'نام و نام خانوادگی را وارد کنید.',
            'buyerName.min' => 'نام و نام خانوادگی را کامل وارد کنید.',
            'buyerMobile.required' => 'شماره موبایل را وارد کنید.',
            'customerType.required' => 'نوع مشتری را انتخاب کنید.',
            'customerType.in' => 'نوع مشتری معتبر نیست.',
            'buyerAddress.required' => 'آدرس کامل را وارد کنید.',
            'buyerAddress.min' => 'آدرس را کامل‌تر وارد کنید.',
            'buyerPostalCode.required' => 'کد پستی را وارد کنید.',
            'buyerNationalId.required' => 'کد ملی را وارد کنید.',
            'buyerCompany.required' => 'نام شرکت را وارد کنید.',
            'buyerCompany.min' => 'نام شرکت را کامل وارد کنید.',
            'buyerCompanyNationalId.required' => 'شناسه ملی شرکت را وارد کنید.',
        ];
    }
}
