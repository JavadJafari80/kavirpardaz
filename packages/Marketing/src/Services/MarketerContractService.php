<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerApplicationNote;
use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerContractAcceptance;
use Packages\Marketing\Models\MarketerContractTemplate;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Security\SensitiveIdentity;
use App\Services\SoftwareDocuments\SoftwareDocumentPdfService;
use App\Support\IranIdentityValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketerContractService
{
    public function __construct(
        private MarketerContractSettingsService $settings,
        private MarketerContractTemplateService $templates,
        private CommissionRateService $rates,
        private SoftwareDocumentPdfService $pdf,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateContractProfile(MarketerProfile $profile, array $data): MarketerProfile
    {
        $nationalId = IranIdentityValidator::normalizeNationalId($data['national_id'] ?? null);
        if (! IranIdentityValidator::isValidNationalId($nationalId)) {
            throw ValidationException::withMessages(['national_id' => 'شماره ملی معتبر نیست.']);
        }

        $iban = IranIdentityValidator::normalizeIban($data['iban'] ?? null);
        if (! IranIdentityValidator::isValidIban($iban)) {
            throw ValidationException::withMessages(['iban' => 'شماره شبا معتبر نیست (IR + ۲۴ رقم با ساختار صحیح).']);
        }

        if (empty($data['iban_ownership_confirmed'])) {
            throw ValidationException::withMessages([
                'iban_ownership_confirmed' => 'تأیید تعلق شماره شبا به خودتان الزامی است.',
            ]);
        }

        $fatherName = trim((string) ($data['father_name'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $name = trim((string) ($data['name'] ?? $profile->user->name ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? $profile->user->last_name ?? ''));
        /** @var User|null $actor */
        $actor = $data['actor'] ?? auth()->user();

        $messages = [];
        if ($fatherName === '') {
            $messages['father_name'] = 'نام پدر الزامی است.';
        }
        if ($address === '') {
            $messages['address'] = 'نشانی الزامی است.';
        }
        if ($name === '') {
            $messages['name'] = 'نام الزامی است.';
        }
        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        return DB::transaction(function () use ($profile, $data, $nationalId, $iban, $fatherName, $address, $name, $lastName, $actor) {
            /** @var MarketerProfile $lockedProfile */
            $lockedProfile = MarketerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $user = User::query()->whereKey($lockedProfile->user_id)->lockForUpdate()->firstOrFail();

            $oldNational = (string) ($lockedProfile->national_id ?? '');
            $oldIban = (string) ($lockedProfile->iban ?? '');
            $afterFinal = filled($lockedProfile->final_contract_accepted_at);

            if ($afterFinal && $nationalId !== $oldNational) {
                if (! $actor?->isAdmin()) {
                    throw ValidationException::withMessages([
                        'national_id' => 'پس از پذیرش قرارداد نهایی، تغییر کد ملی فقط با تأیید مدیر مجاز است.',
                    ]);
                }
            }

            if ($afterFinal && $iban !== $oldIban && empty($data['iban_ownership_confirmed'])) {
                throw ValidationException::withMessages([
                    'iban_ownership_confirmed' => 'برای تغییر شبا پس از قرارداد نهایی، تأیید تعلق شبا الزامی است.',
                ]);
            }

            $user->fill([
                'name' => $name,
                'last_name' => $lastName,
                'national_id' => $nationalId,
                'address' => $address,
            ])->save();

            $lockedProfile->fill([
                'father_name' => $fatherName,
                'national_id' => $nationalId,
                'address' => $address,
                'iban' => $iban,
                'iban_ownership_confirmed' => true,
                'iban_ownership_confirmed_at' => now(),
                'bank_account_holder' => trim((string) ($data['bank_account_holder'] ?? ($name.' '.$lastName))) ?: null,
                'city' => trim((string) ($data['city'] ?? $lockedProfile->city ?? '')) ?: null,
                'marketing_experience' => trim((string) ($data['marketing_experience'] ?? $lockedProfile->marketing_experience ?? '')) ?: null,
                'profile_completed_at' => now(),
            ])->save();

            if ($afterFinal && ($nationalId !== $oldNational || $iban !== $oldIban)) {
                ActivityLogger::log(
                    'marketer.identity_changed_after_final_contract',
                    'تغییر اطلاعات هویتی پس از پذیرش قرارداد نهایی',
                    'marketer',
                    $lockedProfile,
                    SensitiveIdentity::scrubLogProperties([
                        'actor_id' => $actor?->id,
                        'national_id_changed' => $nationalId !== $oldNational,
                        'iban_changed' => $iban !== $oldIban,
                        'national_id' => $nationalId,
                        'iban' => $iban,
                    ])
                );
            } else {
                ActivityLogger::log(
                    'marketer.contract_profile_updated',
                    'تکمیل اطلاعات قرارداد بازاریاب',
                    'marketer',
                    $lockedProfile,
                    SensitiveIdentity::scrubLogProperties(['user_id' => $user->id])
                );
            }

            return $lockedProfile->fresh(['user']);
        });
    }

    public function issueGeneralContract(MarketerProfile $profile, ?User $actor = null): MarketerContract
    {
        $profile->loadMissing('user');
        if (! $profile->isContractProfileComplete()) {
            $missing = implode('، ', $profile->contractProfileCompleteness()['missing']);
            throw ValidationException::withMessages([
                'profile' => 'اطلاعات ضروری بازاریاب کامل نیست: '.$missing,
            ]);
        }

        if (! $this->settings->isComplete()) {
            throw ValidationException::withMessages([
                'company' => 'اطلاعات طرف اول قرارداد در تنظیمات تکمیل نشده است.',
            ]);
        }

        $template = $this->templates->ensureDefaultGeneral($actor);

        return DB::transaction(function () use ($profile, $actor, $template) {
            $this->supersedeOpenContracts($profile, MarketerContract::TYPE_GENERAL);

            $company = $this->settings->snapshot();
            $marketer = $this->marketerSnapshot($profile);
            $contractNumber = $this->nextContractNumber('G');
            $body = $this->renderBody($template->body_html, $company, $marketer, null, [
                'contract_number' => $contractNumber,
                'issued_at' => now()->format('Y/m/d H:i'),
                'template_version' => (string) $template->version,
            ]);

            $contract = MarketerContract::query()->create([
                'marketer_user_id' => $profile->user_id,
                'marketer_profile_id' => $profile->id,
                'type' => MarketerContract::TYPE_GENERAL,
                'contract_number' => $contractNumber,
                'template_id' => $template->id,
                'template_version' => $template->version,
                'status' => MarketerContract::STATUS_ISSUED,
                'company_snapshot' => $company,
                'marketer_snapshot' => $marketer,
                'rates_snapshot' => null,
                'body_html' => $body,
                'body_hash' => hash('sha256', $body),
                'issued_by' => $actor?->id ?? $profile->user_id,
                'issued_at' => now(),
            ]);

            if ($profile->status === MarketerProfile::STATUS_REGISTERED
                || $profile->status === MarketerProfile::STATUS_PENDING
                || $profile->status === MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING
            ) {
                $profile->update(['status' => MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING]);
            }

            return $contract;
        });
    }

    public function acceptGeneralContract(MarketerProfile $profile, MarketerContract $contract, ?string $ip = null, ?string $ua = null): MarketerContractAcceptance
    {
        $this->assertOwnedContract($profile, $contract, MarketerContract::TYPE_GENERAL);

        return DB::transaction(function () use ($profile, $contract, $ip, $ua) {
            /** @var MarketerContract $locked */
            $locked = MarketerContract::query()->whereKey($contract->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === MarketerContract::STATUS_ACCEPTED) {
                return $locked->acceptance()->firstOrFail();
            }

            $acceptance = $this->storeAcceptance($locked, $profile->user_id, $ip, $ua);

            $locked->update([
                'status' => MarketerContract::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);

            $profile->update([
                'terms_accepted' => true,
                'terms_accepted_at' => now(),
                'general_contract_accepted_at' => now(),
                'status' => MarketerProfile::STATUS_AWAITING_CONTACT,
            ]);

            ActivityLogger::log(
                'marketer.general_contract_accepted',
                'پذیرش قرارداد عمومی',
                'marketer',
                $locked,
                ['acceptance_id' => $acceptance->id]
            );

            return $acceptance;
        });
    }

    /**
     * @param  array<int, array{product_id:int, cooperation_status:string, rate_percent?:string|null}>  $items
     */
    public function saveProductCooperations(MarketerProfile $profile, array $items, User $actor): void
    {
        if (! $actor->isAdmin()) {
            abort(403);
        }

        DB::transaction(function () use ($profile, $items, $actor) {
            $productIds = Product::query()->where('is_active', true)->pluck('id')->all();
            $seen = [];

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                if (! in_array($productId, $productIds, true)) {
                    throw ValidationException::withMessages(['product_id' => 'محصول نامعتبر است.']);
                }
                $seen[] = $productId;
                $status = (string) ($item['cooperation_status'] ?? MarketerCommissionRate::COOPERATION_UNSET);

                if ($status === MarketerCommissionRate::COOPERATION_EXCLUDED) {
                    $this->rates->setMarketerCooperation(
                        $profile->user,
                        Product::query()->findOrFail($productId),
                        MarketerCommissionRate::COOPERATION_EXCLUDED,
                        null,
                        $actor
                    );
                } elseif ($status === MarketerCommissionRate::COOPERATION_AGREED) {
                    $rate = (string) ($item['rate_percent'] ?? '');
                    $this->rates->setMarketerCooperation(
                        $profile->user,
                        Product::query()->findOrFail($productId),
                        MarketerCommissionRate::COOPERATION_AGREED,
                        $rate,
                        $actor
                    );
                } else {
                    throw ValidationException::withMessages([
                        'cooperation_status' => 'وضعیت همکاری هر محصول باید مشخص شود.',
                    ]);
                }
            }

            $missing = array_diff($productIds, $seen);
            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'products' => 'وضعیت همکاری همه محصولات فعال باید مشخص شود.',
                ]);
            }

            if (in_array($profile->status, [
                MarketerProfile::STATUS_AWAITING_CONTACT,
                MarketerProfile::STATUS_NEGOTIATING,
                MarketerProfile::STATUS_FINAL_CONTRACT_PENDING,
            ], true)) {
                $profile->update(['status' => MarketerProfile::STATUS_NEGOTIATING]);
            }
        });
    }

    public function assertRatesFullyConfigured(User $marketer): void
    {
        $products = Product::query()->where('is_active', true)->get(['id', 'name']);
        if ($products->isEmpty()) {
            throw ValidationException::withMessages(['products' => 'هیچ محصول فعالی برای تعیین نرخ وجود ندارد.']);
        }

        foreach ($products as $product) {
            $rate = MarketerCommissionRate::query()
                ->where('marketer_user_id', $marketer->id)
                ->where('product_id', $product->id)
                ->first();

            if (! $rate || $rate->cooperation_status === MarketerCommissionRate::COOPERATION_UNSET) {
                throw ValidationException::withMessages([
                    'rates' => 'وضعیت نرخ محصول «'.$product->name.'» مشخص نشده است.',
                ]);
            }

            if ($rate->cooperation_status === MarketerCommissionRate::COOPERATION_AGREED
                && (! $rate->is_active || $rate->rate_percent === null)
            ) {
                throw ValidationException::withMessages([
                    'rates' => 'نرخ توافق‌شده برای محصول «'.$product->name.'» نامعتبر است.',
                ]);
            }
        }
    }

    public function issueFinalContract(MarketerProfile $profile, User $actor): MarketerContract
    {
        if (! $actor->isAdmin()) {
            abort(403);
        }

        $profile->loadMissing('user');

        if (! $profile->general_contract_accepted_at && ! $profile->terms_accepted) {
            throw ValidationException::withMessages(['contract' => 'پذیرش قرارداد عمومی هنوز انجام نشده است.']);
        }
        if (! $profile->isContractProfileComplete()) {
            throw ValidationException::withMessages(['profile' => 'اطلاعات بازاریاب برای قرارداد نهایی کامل نیست.']);
        }
        if (! $this->settings->isComplete()) {
            throw ValidationException::withMessages(['company' => 'اطلاعات شرکت تکمیل نشده است.']);
        }

        $this->assertRatesFullyConfigured($profile->user);

        $template = $this->templates->ensureDefaultGeneral($actor);
        $ratesSnapshot = $this->ratesSnapshot($profile->user);

        return DB::transaction(function () use ($profile, $actor, $template, $ratesSnapshot) {
            $this->supersedeOpenContracts($profile, MarketerContract::TYPE_FINAL);

            $company = $this->settings->snapshot();
            $marketer = $this->marketerSnapshot($profile);
            $contractNumber = $this->nextContractNumber('F');

            $generalBody = $this->renderBody($template->body_html, $company, $marketer, $ratesSnapshot, [
                'contract_number' => $contractNumber,
                'issued_at' => now()->format('Y/m/d H:i'),
                'template_version' => (string) $template->version,
            ]);

            $appendix = $this->renderRatesAppendix($ratesSnapshot, $company['settlement_terms'] ?? '');
            $body = $generalBody.$appendix;

            $contract = MarketerContract::query()->create([
                'marketer_user_id' => $profile->user_id,
                'marketer_profile_id' => $profile->id,
                'type' => MarketerContract::TYPE_FINAL,
                'contract_number' => $contractNumber,
                'template_id' => $template->id,
                'template_version' => $template->version,
                'status' => MarketerContract::STATUS_ISSUED,
                'company_snapshot' => $company,
                'marketer_snapshot' => $marketer,
                'rates_snapshot' => $ratesSnapshot,
                'body_html' => $body,
                'body_hash' => hash('sha256', $body),
                'issued_by' => $actor->id,
                'issued_at' => now(),
            ]);

            $profile->update(['status' => MarketerProfile::STATUS_FINAL_CONTRACT_PENDING]);

            ActivityLogger::log(
                'marketer.final_contract_issued',
                'صدور قرارداد نهایی',
                'marketer',
                $contract,
                ['actor_id' => $actor->id]
            );

            return $contract;
        });
    }

    public function acceptFinalContract(MarketerProfile $profile, MarketerContract $contract, ?string $ip = null, ?string $ua = null): MarketerContractAcceptance
    {
        $this->assertOwnedContract($profile, $contract, MarketerContract::TYPE_FINAL);

        return DB::transaction(function () use ($profile, $contract, $ip, $ua) {
            /** @var MarketerContract $locked */
            $locked = MarketerContract::query()->whereKey($contract->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === MarketerContract::STATUS_ACCEPTED) {
                return $locked->acceptance()->firstOrFail();
            }

            $acceptance = $this->storeAcceptance($locked, $profile->user_id, $ip, $ua);
            $locked->update([
                'status' => MarketerContract::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);

            $profile->update([
                'final_contract_accepted_at' => now(),
                'status' => MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING,
            ]);

            ActivityLogger::log(
                'marketer.final_contract_accepted',
                'پذیرش قرارداد نهایی توسط بازاریاب',
                'marketer',
                $locked,
                ['acceptance_id' => $acceptance->id]
            );

            return $acceptance;
        });
    }

    public function requestFinalContractReview(MarketerProfile $profile, MarketerContract $contract, string $reason): void
    {
        $this->assertOwnedContract($profile, $contract, MarketerContract::TYPE_FINAL);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'ذکر ایراد الزامی است.']);
        }

        MarketerApplicationNote::query()->create([
            'marketer_profile_id' => $profile->id,
            'created_by' => $profile->user_id,
            'type' => MarketerApplicationNote::TYPE_NOTE,
            'body' => 'درخواست بررسی مجدد قرارداد نهایی: '.$reason,
        ]);

        $profile->update(['status' => MarketerProfile::STATUS_NEGOTIATING]);
    }

    public function latestContract(MarketerProfile $profile, string $type): ?MarketerContract
    {
        return MarketerContract::query()
            ->where('marketer_profile_id', $profile->id)
            ->where('type', $type)
            ->whereIn('status', [MarketerContract::STATUS_ISSUED, MarketerContract::STATUS_ACCEPTED])
            ->orderByDesc('id')
            ->first();
    }

    public function pdfResponse(MarketerContract $contract, bool $inline = false)
    {
        $html = $this->wrapPdfHtml($contract);
        $filename = 'contract-'.$contract->contract_number.'.pdf';

        return $inline
            ? $this->pdf->htmlToInlinePdf($html, $filename)
            : $this->pdf->htmlToPdf($html, $filename);
    }

    public function previewHtml(array $company, array $marketer, ?array $rates, MarketerContractTemplate $template): string
    {
        $body = $this->renderBody($template->body_html, $company, $marketer, $rates, [
            'contract_number' => 'PREVIEW',
            'issued_at' => now()->format('Y/m/d H:i'),
            'template_version' => (string) $template->version,
        ]);

        if ($rates !== null) {
            $body .= $this->renderRatesAppendix($rates, $company['settlement_terms'] ?? '');
        }

        return $body;
    }

    /**
     * @return array<string, string>
     */
    public function marketerSnapshot(MarketerProfile $profile): array
    {
        $profile->loadMissing('user');
        $user = $profile->user;

        return [
            'full_name' => trim(($user?->name ?? '').' '.($user?->last_name ?? '')),
            'father_name' => (string) ($profile->father_name ?? ''),
            'national_id' => (string) ($profile->national_id ?? ''),
            'mobile' => (string) ($user?->phone ?? ''),
            'address' => (string) ($profile->address ?? ''),
            'iban' => (string) ($profile->iban ?? ''),
            'bank_account_holder' => (string) ($profile->bank_account_holder ?? ''),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ratesSnapshot(User $marketer): array
    {
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        $rows = [];
        foreach ($products as $product) {
            $rate = MarketerCommissionRate::query()
                ->where('marketer_user_id', $marketer->id)
                ->where('product_id', $product->id)
                ->first();

            $rows[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'cooperation_status' => $rate?->cooperation_status ?? MarketerCommissionRate::COOPERATION_UNSET,
                'cooperation_label' => $rate?->cooperationLabel() ?? 'نامشخص',
                'rate_percent' => $rate && $rate->cooperation_status === MarketerCommissionRate::COOPERATION_AGREED
                    ? (string) $rate->rate_percent
                    : null,
            ];
        }

        return $rows;
    }

    private function storeAcceptance(MarketerContract $contract, int $userId, ?string $ip, ?string $ua): MarketerContractAcceptance
    {
        return MarketerContractAcceptance::query()->create([
            'marketer_contract_id' => $contract->id,
            'marketer_user_id' => $userId,
            'contract_type' => $contract->type,
            'contract_number' => $contract->contract_number,
            'template_version' => $contract->template_version,
            'body_hash' => $contract->body_hash,
            'company_snapshot' => $contract->company_snapshot,
            'marketer_snapshot' => $contract->marketer_snapshot,
            'rates_snapshot' => $contract->rates_snapshot,
            'body_html' => $contract->body_html,
            'status' => 'accepted',
            'ip_address' => $ip,
            'user_agent' => $ua ? mb_substr($ua, 0, 1000) : null,
            'accepted_at' => now(),
        ]);
    }

    private function assertOwnedContract(MarketerProfile $profile, MarketerContract $contract, string $type): void
    {
        if ((int) $contract->marketer_user_id !== (int) $profile->user_id || $contract->type !== $type) {
            abort(403);
        }
        if (! in_array($contract->status, [MarketerContract::STATUS_ISSUED, MarketerContract::STATUS_ACCEPTED], true)) {
            throw ValidationException::withMessages(['contract' => 'این نسخه قرارداد قابل پذیرش نیست.']);
        }
    }

    private function supersedeOpenContracts(MarketerProfile $profile, string $type): void
    {
        MarketerContract::query()
            ->where('marketer_profile_id', $profile->id)
            ->where('type', $type)
            ->where('status', MarketerContract::STATUS_ISSUED)
            ->update(['status' => MarketerContract::STATUS_SUPERSEDED]);
    }

    private function nextContractNumber(string $prefix): string
    {
        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(substr(uniqid(), -6)));
    }

    /**
     * @param  array<string, string>  $company
     * @param  array<string, string>  $marketer
     * @param  array<int, array<string, mixed>>|null  $rates
     * @param  array<string, string>  $meta
     */
    private function renderBody(string $template, array $company, array $marketer, ?array $rates, array $meta): string
    {
        $map = [
            '{{company_name}}' => e($company['company_name'] ?? ''),
            '{{registration_number}}' => e($company['registration_number'] ?? ''),
            '{{company_national_id}}' => e($company['national_id'] ?? ''),
            '{{representative_name}}' => e($company['representative_name'] ?? ''),
            '{{representative_title}}' => e($company['representative_title'] ?? ''),
            '{{company_address}}' => e($company['address'] ?? ''),
            '{{company_phone}}' => e($company['phone'] ?? ''),
            '{{marketer_full_name}}' => e($marketer['full_name'] ?? ''),
            '{{father_name}}' => e($marketer['father_name'] ?? ''),
            '{{national_id}}' => e($marketer['national_id'] ?? ''),
            '{{mobile}}' => e($marketer['mobile'] ?? ''),
            '{{marketer_address}}' => e($marketer['address'] ?? ''),
            '{{iban}}' => e($marketer['iban'] ?? ''),
            '{{contract_number}}' => e($meta['contract_number'] ?? ''),
            '{{issued_at}}' => e($meta['issued_at'] ?? ''),
            '{{template_version}}' => e($meta['template_version'] ?? ''),
        ];

        return strtr($template, $map);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rates
     */
    private function renderRatesAppendix(array $rates, string $settlementTerms): string
    {
        $rows = '';
        foreach ($rates as $row) {
            $rateLabel = ($row['cooperation_status'] ?? '') === MarketerCommissionRate::COOPERATION_AGREED
                ? e((string) $row['rate_percent']).'٪'
                : e((string) ($row['cooperation_label'] ?? '—'));
            $rows .= '<tr><td>'.e((string) $row['product_name']).'</td><td>'.e((string) ($row['cooperation_label'] ?? '')).'</td><td>'.$rateLabel.'</td></tr>';
        }

        return <<<HTML
<h2>پیوست اختصاصی ـ نرخ پورسانت محصولات</h2>
<p>نرخ‌های زیر صرفاً مربوط به همین بازاریاب است و قابل استناد برای دیگران نیست.</p>
<table border="1" cellpadding="6" cellspacing="0" width="100%">
<thead><tr><th>محصول</th><th>وضعیت همکاری</th><th>نرخ توافق‌شده</th></tr></thead>
<tbody>{$rows}</tbody>
</table>
<h3>شرایط تسویه و پرداخت</h3>
<p>{$this->e($settlementTerms)}</p>
HTML;
    }

    private function e(string $value): string
    {
        return e($value);
    }

    private function wrapPdfHtml(MarketerContract $contract): string
    {
        $title = $contract->typeLabel().' '.$contract->contract_number;

        return <<<HTML
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<style>
body{font-family:dejavusans,sans-serif;font-size:11pt;line-height:1.8;color:#111;direction:rtl}
h1,h2,h3{color:#0f3d34}
table{border-collapse:collapse;width:100%;margin-top:12px}
td,th{border:1px solid #ccc;padding:6px;text-align:right}
</style>
</head>
<body>
<h1>{$this->e($title)}</h1>
<p>نسخه قالب: {$this->e((string) $contract->template_version)} | تاریخ صدور: {$this->e(optional($contract->issued_at)->format('Y/m/d H:i') ?? '')}</p>
<hr>
{$contract->body_html}
</body>
</html>
HTML;
    }
}
