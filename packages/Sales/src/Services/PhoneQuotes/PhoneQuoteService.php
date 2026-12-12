<?php

namespace Packages\Sales\Services\PhoneQuotes;

use Packages\Settings\Helpers\SettingsHelper;
use Packages\Sales\Jobs\SendPhoneQuoteSms;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Sales\Models\Quote;
use Packages\Sales\Models\QuoteEvent;
use Packages\Sales\Models\QuoteItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\SoftwareDocuments\CalculationItemMapper;
use Packages\Sales\Services\CheckoutService;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Pricing\Services\PricingService;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhoneQuoteService
{
    public function __construct(
        private ModulePricingService $pricing,
        private CheckoutService $checkout,
        private SoftwareDocumentRenderer $renderer,
    ) {}

    /**
     * @return array<string, string> slug => label
     */
    public function plansForFamily(string $family): array
    {
        $calculator = match ($family) {
            Quote::FAMILY_SEPIDAR => Product::CALCULATOR_MODULE,
            Quote::FAMILY_DASHT => Product::CALCULATOR_DASHT,
            Quote::FAMILY_CLOUD => Product::CALCULATOR_CLOUD,
            default => null,
        };

        if (! $calculator) {
            return [];
        }

        return PricingPlan::query()
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('calculator_type', $calculator)->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (PricingPlan $plan) => [
                $plan->slug => trim(($plan->product?->name ? $plan->product->name.' — ' : '').$plan->name),
            ])
            ->all();
    }

    /**
     * @param  array<int, int|string>  $moduleIds
     * @param  array<int|string, int|string>  $optionQuantities
     * @return array{plan: PricingPlan, calculation: array}
     */
    public function calculate(
        string $planSlug,
        array $moduleIds,
        array $optionQuantities,
        ?int $periodMonths = null,
        bool $applyConcurrent = false,
    ): array {
        $context = $this->checkout->buildContext(
            $planSlug,
            $moduleIds,
            $optionQuantities,
            $periodMonths,
            $applyConcurrent
        );

        return [
            'plan' => $context['plan'],
            'period' => $context['period'],
            'calculation' => $context['calculation'],
        ];
    }

    /**
     * @param  array{
     *   software_family: string,
     *   plan_slug: string,
     *   module_ids: array,
     *   option_quantities?: array,
     *   period_months?: ?int,
     *   apply_concurrent?: bool,
     *   customer_name: string,
     *   customer_phone: string,
     *   customer_company?: ?string,
     *   customer_national_id?: ?string,
     *   customer_notes?: ?string,
     *   internal_notes?: ?string,
     *   manual_discount_amount?: string|float|int|null,
     *   valid_days?: int
     * }  $payload
     * @return array{quote: Quote, plain_token: string}
     */
    public function issue(array $payload, User $creator, bool $allowManualDiscount = false): array
    {
        $family = (string) ($payload['software_family'] ?? '');
        if (! isset(Quote::SOFTWARE_FAMILIES[$family])) {
            throw ValidationException::withMessages(['software_family' => 'نوع نرم‌افزار معتبر نیست.']);
        }

        $planSlug = (string) ($payload['plan_slug'] ?? '');
        $moduleIds = $payload['module_ids'] ?? [];
        $optionQuantities = $payload['option_quantities'] ?? [];
        $periodMonths = isset($payload['period_months']) ? (int) $payload['period_months'] : null;
        $applyConcurrent = (bool) ($payload['apply_concurrent'] ?? false);

        $built = $this->calculate($planSlug, $moduleIds, $optionQuantities, $periodMonths, $applyConcurrent);
        $plan = $built['plan'];
        $period = $built['period'];
        $calculation = $built['calculation'];

        $name = trim((string) ($payload['customer_name'] ?? ''));
        $mobile = $this->checkout->normalizeMobile((string) ($payload['customer_phone'] ?? ''));
        $company = trim((string) ($payload['customer_company'] ?? '')) ?: null;
        $nationalId = trim((string) ($payload['customer_national_id'] ?? '')) ?: null;
        $customerNotes = trim((string) ($payload['customer_notes'] ?? '')) ?: null;
        $internalNotes = trim((string) ($payload['internal_notes'] ?? '')) ?: null;

        if ($name === '' || mb_strlen($name) < 3) {
            throw ValidationException::withMessages(['customer_name' => 'نام و نام خانوادگی را کامل وارد کنید.']);
        }
        if ($mobile === null) {
            throw ValidationException::withMessages(['customer_phone' => 'شماره موبایل معتبر نیست.']);
        }
        if ($nationalId !== null && ! preg_match('/^\d{10,11}$/', $nationalId)) {
            throw ValidationException::withMessages(['customer_national_id' => 'شناسه ملی/کد اقتصادی معتبر نیست.']);
        }

        $manualDiscount = bcadd((string) ($payload['manual_discount_amount'] ?? '0'), '0', 2);
        if (bccomp($manualDiscount, '0', 2) === 1) {
            if (! $allowManualDiscount) {
                throw ValidationException::withMessages(['manual_discount_amount' => 'مجوز اعمال تخفیف دستی را ندارید.']);
            }
            if (bccomp($manualDiscount, (string) $calculation['total'], 2) === 1) {
                throw ValidationException::withMessages(['manual_discount_amount' => 'تخفیف نمی‌تواند از مبلغ کل بیشتر باشد.']);
            }
        } else {
            $manualDiscount = '0.00';
        }

        $promoDiscount = bcadd(
            bcadd(
                (string) ($calculation['composition_discount'] ?? '0'),
                bcadd((string) ($calculation['promotion_discount'] ?? '0'), (string) ($calculation['concurrent_discount'] ?? '0'), 2),
                2
            ),
            bcadd((string) ($calculation['period_discount'] ?? '0'), (string) ($calculation['discount_amount'] ?? '0'), 2),
            2
        );
        $discountTotal = bcadd($promoDiscount, $manualDiscount, 2);
        $finalTotal = bcsub((string) $calculation['total'], $manualDiscount, 2);
        if (bccomp($finalTotal, '0', 2) === -1) {
            $finalTotal = '0.00';
        }

        $validDays = max(1, min(60, (int) ($payload['valid_days'] ?? 7)));
        $plainToken = Str::random(48);
        $tokenHash = hash('sha256', $plainToken);

        $quote = DB::transaction(function () use (
            $family, $plan, $period, $calculation, $name, $mobile, $company, $nationalId,
            $customerNotes, $internalNotes, $promoDiscount, $manualDiscount, $discountTotal,
            $finalTotal, $validDays, $tokenHash, $creator, $moduleIds, $optionQuantities, $periodMonths,
            $applyConcurrent
        ) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                [
                    'full_name' => $name,
                    'type' => $company ? Customer::TYPE_COMPANY : Customer::TYPE_INDIVIDUAL,
                    'status' => Customer::STATUS_ACTIVE,
                    'company_name' => $company,
                    'national_id' => $nationalId,
                ]
            );

            if ($customer->trashed()) {
                $customer->restore();
            }

            $customer->fill([
                'full_name' => $name,
                'company_name' => $company ?: $customer->company_name,
                'national_id' => $nationalId ?: $customer->national_id,
                'type' => $company ? Customer::TYPE_COMPANY : ($customer->type ?: Customer::TYPE_INDIVIDUAL),
            ]);
            if ($customer->isDirty()) {
                $customer->save();
            }

            $quote = Quote::create([
                'quote_number' => PricingService::generateQuoteNumberPublic(),
                'channel' => Quote::CHANNEL_PHONE_SUPPORT,
                'software_family' => $family,
                'pricing_plan_slug' => $plan->slug,
                'customer_id' => $customer->id,
                'customer_name' => $name,
                'customer_phone' => $mobile,
                'customer_company' => $company,
                'customer_national_id' => $nationalId,
                'status' => Quote::STATUS_SENT,
                'subtotal' => $calculation['subtotal'] ?? '0',
                'discount_amount' => $discountTotal,
                'manual_discount_amount' => $manualDiscount,
                'tax_amount' => $calculation['tax_amount'] ?? '0',
                'total_amount' => $finalTotal,
                'valid_until' => now()->addDays($validDays)->toDateString(),
                'terms' => 'پیش‌فاکتور تلفنی «'.$plan->name.'» — '.($plan->product?->name ?? ''),
                'customer_notes' => $customerNotes,
                'internal_notes' => $internalNotes,
                'authorized_by' => bccomp($manualDiscount, '0', 2) === 1 ? $creator->id : null,
                'created_by' => $creator->id,
                'issued_at' => now(),
                'public_token_hash' => $tokenHash,
                'sms_status' => Quote::SMS_PENDING,
                'selection_snapshot' => [
                    'plan' => [
                        'id' => $plan->id,
                        'slug' => $plan->slug,
                        'name' => $plan->name,
                        'product_name' => $plan->product?->name,
                        'calculator_type' => $plan->product?->calculator_type,
                    ],
                    'period' => $period ? [
                        'id' => $period->id,
                        'months' => $period->months,
                        'name' => method_exists($period, 'label') ? $period->label() : (string) $period->months,
                    ] : null,
                    'module_ids' => array_map('intval', array_values($moduleIds)),
                    'option_quantities' => collect($optionQuantities)->mapWithKeys(
                        fn ($qty, $id) => [(int) $id => (int) $qty]
                    )->all(),
                    'period_months' => $periodMonths,
                    'apply_concurrent' => $applyConcurrent,
                    'calculation' => $calculation,
                    'promo_discount' => $promoDiscount,
                    'manual_discount' => $manualDiscount,
                    'final_total' => $finalTotal,
                ],
            ]);

            foreach ($calculation['items'] as $item) {
                if (bccomp((string) ($item['line_total'] ?? '0'), '0', 2) === 0 && (int) ($item['quantity'] ?? 0) <= 0) {
                    continue;
                }

                $amounts = CalculationItemMapper::toPersistedAmounts($item);

                QuoteItem::create([
                    'quote_id' => $quote->id,
                    'product_id' => $plan->product_id,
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
                throw ValidationException::withMessages(['module_ids' => 'هیچ قلمی برای پیش‌فاکتور انتخاب نشده است.']);
            }

            $this->renderer->ensureSnapshot($quote);

            $this->recordEvent($quote, 'issued', 'صدور پیش‌فاکتور تلفنی', [
                'total' => $finalTotal,
                'plan' => $plan->slug,
            ], $creator);

            ActivityLogger::log('create', 'صدور پیش‌فاکتور تلفنی '.$quote->quote_number, 'phone_quotes', $quote);

            return $quote->load('items', 'customer', 'creator');
        });

        return ['quote' => $quote, 'plain_token' => $plainToken];
    }

    public function publicUrl(string $plainToken): string
    {
        return url('/'.$this->publicPath($plainToken));
    }

    /**
     * Path-only segment for SMS.ir templates (fixed domain + #URL#).
     * Example template: https://kavirpardaz.com/#URL#
     */
    public function publicPath(string $plainToken): string
    {
        return 'quote/view/'.$plainToken;
    }

    public function findByPlainToken(string $plainToken): ?Quote
    {
        $hash = hash('sha256', $plainToken);

        return Quote::query()
            ->phoneSupport()
            ->where('public_token_hash', $hash)
            ->first();
    }

    public function markViewed(Quote $quote): void
    {
        if ($quote->viewed_at) {
            return;
        }

        $quote->update([
            'viewed_at' => now(),
            'status' => $quote->status === Quote::STATUS_SENT ? Quote::STATUS_VIEWED : $quote->status,
        ]);

        $this->recordEvent($quote, 'viewed', 'مشاهده لینک توسط مشتری');
    }

    public function revoke(Quote $quote, User $actor, ?string $reason = null): void
    {
        if ($quote->converted_order_id) {
            throw ValidationException::withMessages(['quote' => 'پیش‌فاکتور پرداخت‌شده قابل ابطال نیست.']);
        }

        $quote->update([
            'status' => Quote::STATUS_CANCELLED,
            'link_revoked_at' => now(),
            // Invalidate any outstanding public link immediately.
            'public_token_hash' => null,
        ]);

        $this->recordEvent($quote, 'revoked', $reason ?: 'ابطال پیش‌فاکتور', [], $actor);
        ActivityLogger::log('update', 'ابطال پیش‌فاکتور تلفنی '.$quote->quote_number, 'phone_quotes', $quote);
    }

    public function extendValidity(Quote $quote, int $days, User $actor): void
    {
        $days = max(1, min(60, $days));
        $base = $quote->valid_until && $quote->valid_until->isFuture()
            ? $quote->valid_until->copy()
            : now();

        $quote->update([
            'valid_until' => $base->addDays($days)->toDateString(),
            'status' => in_array($quote->status, [Quote::STATUS_EXPIRED, Quote::STATUS_CANCELLED], true)
                ? Quote::STATUS_SENT
                : $quote->status,
            'link_revoked_at' => null,
        ]);

        $this->recordEvent($quote, 'extended', 'تمدید اعتبار به مدت '.$days.' روز', [
            'valid_until' => $quote->valid_until?->toDateString(),
        ], $actor);
    }

    /**
     * Create software order from frozen quote totals (no price recalculation).
     */
    public function startPayment(Quote $quote): Order
    {
        if (! $quote->isPayable()) {
            throw ValidationException::withMessages(['quote' => 'این پیش‌فاکتور قابل پرداخت نیست.']);
        }

        return DB::transaction(function () use ($quote) {
            $quote = Quote::query()->lockForUpdate()->findOrFail($quote->id);

            if (! $quote->isPayable()) {
                throw ValidationException::withMessages(['quote' => 'این پیش‌فاکتور قابل پرداخت نیست.']);
            }

            $existing = Order::query()
                ->where('quote_id', $quote->id)
                ->where('payment_status', '!=', Order::PAYMENT_PAID)
                ->latest('id')
                ->first();

            if ($existing) {
                $quote->update(['payment_started_at' => $quote->payment_started_at ?? now()]);

                return $existing->load('items', 'customer');
            }

            $snapshot = $quote->selection_snapshot ?? [];

            $order = Order::create([
                'order_number' => 'O-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'tracking_code' => strtoupper(Str::random(12)),
                'customer_id' => $quote->customer_id,
                'quote_id' => $quote->id,
                'user_id' => $quote->created_by,
                'source' => Order::SOURCE_QUOTE,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $quote->subtotal,
                'discount_amount' => $quote->discount_amount,
                'tax_amount' => $quote->tax_amount,
                'total_amount' => $quote->total_amount,
                'paid_amount' => '0.00',
                'buyer_name' => $quote->customer_name,
                'buyer_mobile' => $quote->customer_phone,
                'buyer_company' => $quote->customer_company,
                'buyer_national_id' => $quote->customer_national_id,
                'terms' => $quote->terms,
                'snapshot' => $snapshot,
            ]);

            foreach ($quote->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name_snapshot' => $item->product_name_snapshot,
                    'sku_snapshot' => $item->sku_snapshot,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => (int) ($item->discount_percent ?? 0),
                    'discount_amount' => $item->discount_amount,
                    'line_total' => $item->line_total,
                ]);
            }

            $quote->update([
                'payment_started_at' => now(),
                'status' => in_array($quote->status, [Quote::STATUS_SENT, Quote::STATUS_VIEWED], true)
                    ? Quote::STATUS_VIEWED
                    : $quote->status,
            ]);

            $this->recordEvent($quote, 'payment_started', 'آغاز پرداخت آنلاین', [
                'order_number' => $order->order_number,
            ]);

            return $order->load('items', 'customer');
        });
    }

    public function markPaidFromOrder(Order $order): void
    {
        if (! $order->quote_id) {
            return;
        }

        $quote = Quote::query()->find($order->quote_id);
        if (! $quote || ! $quote->isPhoneSupport()) {
            return;
        }

        $quote->update([
            'status' => Quote::STATUS_CONVERTED,
            'converted_order_id' => $order->id,
        ]);

        $this->recordEvent($quote, 'paid', 'پرداخت موفق', [
            'order_number' => $order->order_number,
            'amount' => (string) $order->total_amount,
        ]);
    }

    /**
     * Rotate public token (raw token is never stored) and queue SMS.
     *
     * @return array{plain_token: string, url: string}
     */
    public function queueSms(Quote $quote, ?User $actor = null): array
    {
        $plainToken = Str::random(48);
        $quote->update([
            'public_token_hash' => hash('sha256', $plainToken),
            'link_revoked_at' => null,
            'sms_status' => Quote::SMS_PENDING,
            'sms_last_error' => null,
        ]);

        SendPhoneQuoteSms::dispatch($quote->id, $plainToken);

        $this->recordEvent($quote, 'sms_queued', 'پیامک در صف ارسال قرار گرفت', [
            'mobile' => $quote->customer_phone,
        ], $actor);

        return [
            'plain_token' => $plainToken,
            'url' => $this->publicUrl($plainToken),
        ];
    }

    /** @return array{plain_token: string, url: string} */
    public function rotatePublicLink(Quote $quote, ?User $actor = null): array
    {
        $plainToken = Str::random(48);
        $quote->update([
            'public_token_hash' => hash('sha256', $plainToken),
            'link_revoked_at' => null,
        ]);

        $this->recordEvent($quote, 'link_rotated', 'لینک عمومی جدید صادر شد', [], $actor);

        return [
            'plain_token' => $plainToken,
            'url' => $this->publicUrl($plainToken),
        ];
    }

    public function smsMessage(Quote $quote, string $url): string
    {
        $site = (string) SettingsHelper::get('site_title', 'کویر پرداز ارگ');
        $amount = number_format((float) $quote->total_amount);

        // Prefer full URL when provided; otherwise keep SMS.ir-friendly fixed-domain form.
        $link = $url !== '' ? $url : ('https://kavirpardaz.com/'.$this->publicPath('TOKEN'));

        return "مشتری گرامی، پیش‌فاکتور خرید نرم‌افزار شما در شرکت {$site} صادر شد.\n\n"
            ."شماره پیش‌فاکتور: {$quote->quote_number}\n"
            ."مبلغ قابل پرداخت: {$amount} ریال\n\n"
            ."مشاهده و پرداخت:\n{$link}";
    }

    public function recordEvent(Quote $quote, string $event, ?string $message = null, array $payload = [], ?User $user = null): void
    {
        QuoteEvent::create([
            'quote_id' => $quote->id,
            'user_id' => $user?->id,
            'event' => $event,
            'message' => $message,
            'payload' => $payload ?: null,
        ]);
    }
}
