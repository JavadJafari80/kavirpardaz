<?php

namespace App\Services\SoftwareDocuments;

use Packages\Customers\Models\Customer;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Sales\Models\Quote;
use Packages\Sales\Models\QuoteItem;
use App\Models\User;
use App\Support\SoftwareDocuments\CalculationItemMapper;
use Packages\Sales\Services\CheckoutService;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Pricing\Services\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstantProformaService
{
    public function __construct(
        protected CheckoutService $checkout,
        protected SoftwareDocumentRenderer $renderer,
        protected SoftwareDocumentPdfService $pdf,
        protected ModulePricingService $pricing,
    ) {}

    /**
     * @param  array{name: string, mobile: string, email?: ?string, company?: ?string, address?: ?string}  $buyer
     * @param  array<string, mixed>  $calculation  Selection hint only; amounts are recalculated server-side.
     */
    public function createQuoteFromCalculation(PricingPlan $plan, array $calculation, array $buyer, ?User $user = null): Quote
    {
        $moduleIds = array_map('intval', $calculation['module_ids'] ?? []);
        $optionQuantities = $calculation['option_quantities'] ?? [];

        if ($moduleIds === [] && empty($calculation['items']) && empty($optionQuantities)) {
            throw ValidationException::withMessages([
                'calculation' => 'ابتدا پیکربندی را کامل کنید تا قیمت نهایی محاسبه شود.',
            ]);
        }

        $period = null;
        if (! empty($calculation['period']['id'])) {
            $period = PricingPeriod::query()
                ->where('pricing_plan_id', $plan->id)
                ->where('id', (int) $calculation['period']['id'])
                ->where('is_active', true)
                ->first();
        }

        // Never trust client-supplied money fields — recompute from selection.
        $calculation = $this->pricing->calculate(
            $plan,
            $moduleIds,
            $optionQuantities,
            null,
            $plan->tax_rate_id ? (int) $plan->tax_rate_id : null,
            false,
            null,
            $period
        );

        if (empty($calculation['items']) || empty($calculation['total'])) {
            throw ValidationException::withMessages([
                'calculation' => 'ابتدا پیکربندی را کامل کنید تا قیمت نهایی محاسبه شود.',
            ]);
        }

        $name = trim((string) ($buyer['name'] ?? ''));
        $mobile = $this->checkout->normalizeMobile((string) ($buyer['mobile'] ?? ''));
        $email = trim((string) ($buyer['email'] ?? '')) ?: null;
        $company = trim((string) ($buyer['company'] ?? '')) ?: null;
        $address = trim((string) ($buyer['address'] ?? '')) ?: null;

        if ($name === '' || mb_strlen($name) < 3) {
            throw ValidationException::withMessages(['proformaName' => 'نام و نام خانوادگی را کامل وارد کنید.']);
        }

        if ($mobile === null) {
            throw ValidationException::withMessages(['proformaMobile' => 'شماره موبایل معتبر نیست (مثال: ۰۹۱۲۳۴۵۶۷۸۹).']);
        }

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['proformaEmail' => 'ایمیل واردشده معتبر نیست.']);
        }

        $creatorId = $user?->id ?? User::query()->orderBy('id')->value('id');
        if (! $creatorId) {
            throw ValidationException::withMessages([
                'proformaName' => 'در حال حاضر امکان صدور پیش‌فاکتور وجود ندارد. لطفاً با پشتیبانی تماس بگیرید.',
            ]);
        }

        $discountTotal = bcadd(
            bcadd(
                (string) ($calculation['composition_discount'] ?? '0'),
                bcadd((string) ($calculation['promotion_discount'] ?? '0'), (string) ($calculation['concurrent_discount'] ?? '0'), 2),
                2
            ),
            bcadd((string) ($calculation['period_discount'] ?? '0'), (string) ($calculation['discount_amount'] ?? '0'), 2),
            2
        );

        return DB::transaction(function () use ($plan, $calculation, $name, $mobile, $email, $company, $address, $creatorId, $discountTotal) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                [
                    'full_name' => $name,
                    'type' => Customer::TYPE_INDIVIDUAL,
                    'status' => Customer::STATUS_ACTIVE,
                    'email' => $email,
                    'company_name' => $company,
                    'address' => $address,
                ]
            );

            if ($customer->trashed()) {
                $customer->restore();
            }

            $customer->fill([
                'full_name' => $name,
                'email' => $email ?: $customer->email,
                'company_name' => $company ?: $customer->company_name,
                'address' => $address ?: $customer->address,
            ]);

            if ($customer->isDirty()) {
                $customer->save();
            }

            $quote = Quote::create([
                'quote_number' => PricingService::generateQuoteNumberPublic(),
                'customer_id' => $customer->id,
                'customer_name' => $name,
                'customer_phone' => $mobile,
                'customer_email' => $email,
                'customer_company' => $company,
                'customer_address' => $address,
                'status' => Quote::STATUS_SENT,
                'subtotal' => $calculation['subtotal'] ?? '0',
                'discount_amount' => $discountTotal,
                'tax_amount' => $calculation['tax_amount'] ?? '0',
                'total_amount' => $calculation['total'] ?? '0',
                'valid_until' => now()->addDays(7)->toDateString(),
                'terms' => 'پیش‌فاکتور صادرشده از پیکربندی «'.($plan->name).'» — محصول '.($plan->product?->name ?? ''),
                'created_by' => $creatorId,
            ]);

            $productId = $plan->product_id;

            foreach ($calculation['items'] as $item) {
                if (bccomp((string) ($item['line_total'] ?? '0'), '0', 2) === 0 && (int) ($item['quantity'] ?? 0) <= 0) {
                    continue;
                }

                $amounts = CalculationItemMapper::toPersistedAmounts($item);

                QuoteItem::create([
                    'quote_id' => $quote->id,
                    'product_id' => $productId,
                    'product_name_snapshot' => (string) ($item['name'] ?? 'قلم'),
                    'sku_snapshot' => ($item['type'] ?? 'item').'-'.($item['id'] ?? 'base'),
                    'quantity' => $amounts['quantity'],
                    'unit_price' => $amounts['unit_price'],
                    'discount_percent' => $amounts['discount_percent'],
                    'discount_amount' => $amounts['discount_amount'],
                    'line_total' => $amounts['line_total'],
                ]);
            }

            if ($quote->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'calculation' => 'هیچ قلمی برای پیش‌فاکتور انتخاب نشده است.',
                ]);
            }

            return $quote->load('items', 'customer');
        });
    }

    public function downloadPdf(Quote $quote): StreamedResponse
    {
        $html = $this->renderer->renderHtml($quote, assetMode: 'path');
        $binary = $this->pdf->htmlToBinary($html);
        $filename = 'proforma-'.($quote->quote_number ?: $quote->id).'.pdf';

        return response()->streamDownload(function () use ($binary) {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
