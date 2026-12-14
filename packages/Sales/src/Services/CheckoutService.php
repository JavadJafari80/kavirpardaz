<?php

namespace Packages\Sales\Services;

use App\Helpers\GeneralHelper;
use App\Support\IranIdentityValidator;
use App\Support\SoftwareDocuments\CalculationItemMapper;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Sales\Support\CheckoutBuyerValidator;
use App\Models\User;
use App\Models\UserNotification;
use Packages\Sales\Notifications\OrderCreatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * The shared checkout service for every calculator (Sepidar, Dasht, Sepidar
 * Cloud and any future plan based product).
 *
 * The browser only ever sends SELECTIONS (plan, module ids, option
 * quantities, period months and buyer info). Every amount is recalculated on
 * the server through ModulePricingService before the order is written, and
 * the selected state is stored as an immutable snapshot on the order.
 */
class CheckoutService
{
    public function __construct(
        private ModulePricingService $pricing,
        private CheckoutBuyerValidator $buyerValidator,
    ) {}

    /**
     * Normalises a Persian/Arabic digit mobile number to its canonical form.
     * Returns null when the value is not a valid Iranian mobile number.
     */
    public function normalizeMobile(string $mobile): ?string
    {
        return IranIdentityValidator::normalizeMobile(
            GeneralHelper::persianToEnglishNumbers(trim($mobile))
        );
    }

    /**
     * Rebuilds the pricing context from database state only.
     *
     * @param  array<int, int|string>  $moduleIds
     * @param  array<int|string, int|string>  $optionQuantities
     * @return array{plan: PricingPlan, period: ?PricingPeriod, calculation: array}
     */
    public function buildContext(
        string $planSlug,
        array $moduleIds,
        array $optionQuantities,
        ?int $periodMonths,
        bool $applyConcurrent = false,
    ): array {
        $plan = PricingPlan::query()->where('slug', $planSlug)->with(['product', 'taxRate'])->first();

        if (! $plan || ! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => 'طرح انتخاب‌شده معتبر یا فعال نیست.',
            ]);
        }

        $period = null;

        if ($periodMonths) {
            $period = $plan->periodByMonths((int) $periodMonths);

            if (! $period) {
                throw ValidationException::withMessages([
                    'period' => 'دوره اشتراک انتخاب‌شده برای این طرح معتبر نیست.',
                ]);
            }
        }

        $calculation = $this->pricing->calculate(
            $plan,
            array_map('intval', $moduleIds),
            $optionQuantities,
            null,
            $plan->tax_rate_id ? (int) $plan->tax_rate_id : null,
            $applyConcurrent,
            null,
            $period
        );

        return ['plan' => $plan, 'period' => $period, 'calculation' => $calculation];
    }

    /**
     * Creates a pending order from a calculator selection with an immutable
     * snapshot. All amounts come from a fresh server-side recalculation.
     *
     * @param  array<int, int|string>  $moduleIds
     * @param  array<int|string, int|string>  $optionQuantities
     * @param  array{
     *   name: string,
     *   mobile: string,
     *   type?: string,
     *   company?: ?string,
     *   national_id?: ?string,
     *   company_national_id?: ?string,
     *   address?: string,
     *   postal_code?: string
     * }  $buyer
     */
    public function createOrder(
        string $planSlug,
        array $moduleIds,
        array $optionQuantities,
        ?int $periodMonths,
        array $buyer,
        ?User $user = null
    ): Order {
        $identity = $this->buyerValidator->validated($buyer);

        $context = $this->buildContext($planSlug, $moduleIds, $optionQuantities, $periodMonths);
        $calculation = $context['calculation'];
        $plan = $context['plan'];
        $period = $context['period'];

        $order = DB::transaction(function () use ($plan, $period, $calculation, $identity, $user) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $identity['mobile']],
                [
                    'full_name' => $identity['name'],
                    'type' => $identity['type'],
                    'status' => Customer::STATUS_ACTIVE,
                ]
            );

            if ($customer->trashed()) {
                $customer->restore();
            }

            // فقط فیلدهای مرتبط با همین سفارش به‌روز می‌شوند؛ هویت نوع دیگر پاک نمی‌شود.
            $customer->fill([
                'full_name' => $identity['name'],
                'type' => $identity['type'],
                'address' => $identity['address'],
                'postal_code' => $identity['postal_code'],
                'status' => Customer::STATUS_ACTIVE,
            ]);

            if ($identity['type'] === Customer::TYPE_INDIVIDUAL) {
                $customer->fill([
                    'national_id' => $identity['national_id'],
                ]);
            } else {
                $customer->fill([
                    'company_name' => $identity['company'],
                    'company_national_id' => $identity['company_national_id'],
                    'company_address' => $identity['address'],
                    'company_postal_code' => $identity['postal_code'],
                ]);
            }

            if ($customer->isDirty()) {
                $customer->save();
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

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_code' => $this->generateTrackingCode(),
                'customer_id' => $customer->id,
                'user_id' => $user?->id,
                'source' => Order::SOURCE_CHECKOUT,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $calculation['subtotal'],
                'discount_amount' => $discountTotal,
                'tax_amount' => $calculation['tax_amount'],
                'total_amount' => $calculation['total'],
                'paid_amount' => '0.00',
                'buyer_name' => $identity['name'],
                'buyer_mobile' => $identity['mobile'],
                'buyer_company' => $identity['company'],
                'buyer_national_id' => $identity['national_id'],
                'buyer_type' => $identity['type'],
                'buyer_company_national_id' => $identity['company_national_id'],
                'buyer_address' => $identity['address'],
                'buyer_postal_code' => $identity['postal_code'],
                'snapshot' => $this->buildSnapshot($plan, $period, $calculation),
            ]);

            foreach ($calculation['items'] as $item) {
                $amounts = CalculationItemMapper::toPersistedAmounts($item);

                $order->items()->create([
                    'product_name_snapshot' => $item['name'],
                    'sku_snapshot' => $item['type'].'-'.($item['id'] ?? 'base'),
                    'quantity' => $amounts['quantity'],
                    'unit_price' => $amounts['unit_price'],
                    'discount_percent' => $amounts['discount_percent'],
                    'discount_amount' => $amounts['discount_amount'],
                    'line_total' => $amounts['line_total'],
                ]);
            }

            return $order->load('items', 'customer');
        });

        $this->notifyAdminsAfterCommit(
            'order_created',
            OrderCreatedNotification::class,
            $order,
            'سفارش جدید ثبت شد: '.$order->order_number,
            'سفارش «'.$plan->name.'» به مبلغ '.$order->total_amount.' '.$order->getCurrency().' توسط '.($user?->name ?? $identity['name']).' ثبت شد.'
        );

        return $order;
    }

    /**
     * Server-side quote for a fixed-price product. Browser amounts are ignored;
     * tax uses the same rounding as the module calculator and is not applied twice.
     *
     * @return array{
     *   product: Product,
     *   base: string,
     *   tax_rate: array{id: int, name: string, rate: string},
     *   tax_amount: string,
     *   total: string,
     *   currency: string
     * }
     */
    public function quoteFixed(Product|string $product): array
    {
        $product = $product instanceof Product
            ? $product
            : Product::query()->where('slug', $product)->first();

        if (! $product || ! $product->isFixedPrice() || ! $product->isPublished()) {
            throw ValidationException::withMessages([
                'product' => 'این محصول برای خرید مستقیم در دسترس نیست.',
            ]);
        }

        $base = bcadd((string) $product->base_price, '0', 2);
        if (bccomp($base, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'base_price' => 'قیمت پایه این محصول تنظیم نشده است.',
            ]);
        }

        $taxRate = $product->tax_rate_id
            ? TaxRate::query()->where('id', $product->tax_rate_id)->active()->effectiveOn(today())->first()
            : null;

        if (! $taxRate) {
            throw ValidationException::withMessages([
                'tax' => 'نرخ مالیات معتبر برای این محصول تنظیم نشده است.',
            ]);
        }

        $taxAmount = $this->pricing->taxAmount($base, (string) $taxRate->rate);
        $total = bcadd($base, $taxAmount, 2);

        return [
            'product' => $product,
            'base' => $base,
            'tax_rate' => [
                'id' => (int) $taxRate->id,
                'name' => (string) $taxRate->name,
                'rate' => (string) $taxRate->rate,
            ],
            'tax_amount' => $taxAmount,
            'total' => $total,
            'currency' => 'تومان',
        ];
    }

    /**
     * Pending software order for a fixed-price product. Selections and client
     * totals are not accepted; the snapshot freezes the rate and amounts.
     *
     * @param  array<string, mixed>  $buyer
     */
    public function createFixedOrder(string $slug, array $buyer, ?User $user = null): Order
    {
        $identity = $this->buyerValidator->validated($buyer);
        $quote = $this->quoteFixed($slug);
        /** @var Product $product */
        $product = $quote['product'];

        $order = DB::transaction(function () use ($product, $quote, $identity, $user) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $identity['mobile']],
                [
                    'full_name' => $identity['name'],
                    'type' => $identity['type'],
                    'status' => Customer::STATUS_ACTIVE,
                ]
            );

            if ($customer->trashed()) {
                $customer->restore();
            }

            $customer->fill([
                'full_name' => $identity['name'],
                'type' => $identity['type'],
                'address' => $identity['address'],
                'postal_code' => $identity['postal_code'],
                'status' => Customer::STATUS_ACTIVE,
            ]);

            if ($identity['type'] === Customer::TYPE_INDIVIDUAL) {
                $customer->fill([
                    'national_id' => $identity['national_id'],
                ]);
            } else {
                $customer->fill([
                    'company_name' => $identity['company'],
                    'company_national_id' => $identity['company_national_id'],
                    'company_address' => $identity['address'],
                    'company_postal_code' => $identity['postal_code'],
                ]);
            }

            if ($customer->isDirty()) {
                $customer->save();
            }

            $educationType = is_string($product->education_subject_type) && $product->education_subject_type !== ''
                ? $product->education_subject_type
                : null;
            $educationId = $educationType && $product->education_subject_id
                ? (int) $product->education_subject_id
                : null;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_code' => $this->generateTrackingCode(),
                'customer_id' => $customer->id,
                'user_id' => $user?->id,
                'source' => Order::SOURCE_CHECKOUT,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $quote['base'],
                'discount_amount' => '0.00',
                'tax_amount' => $quote['tax_amount'],
                'total_amount' => $quote['total'],
                'paid_amount' => '0.00',
                'buyer_name' => $identity['name'],
                'buyer_mobile' => $identity['mobile'],
                'buyer_company' => $identity['company'],
                'buyer_national_id' => $identity['national_id'],
                'buyer_type' => $identity['type'],
                'buyer_company_national_id' => $identity['company_national_id'],
                'buyer_address' => $identity['address'],
                'buyer_postal_code' => $identity['postal_code'],
                'snapshot' => [
                    'kind' => 'fixed_software',
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'calculator_type' => Product::CALCULATOR_FIXED,
                    'plan' => [
                        'id' => null,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'level' => null,
                        'type' => 'fixed',
                    ],
                    'modules' => [],
                    'module_ids' => [],
                    'options' => [],
                    'education_subject_type' => $educationId ? $educationType : null,
                    'education_subject_id' => $educationId,
                    'currency' => $quote['currency'],
                    'totals' => [
                        'subtotal' => $quote['base'],
                        'discount_amount' => '0.00',
                        'tax_rate' => $quote['tax_rate'],
                        'tax_amount' => $quote['tax_amount'],
                        'total' => $quote['total'],
                    ],
                ],
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'sku_snapshot' => $product->sku,
                'quantity' => 1,
                'unit_price' => $quote['base'],
                'discount_percent' => 0,
                'discount_amount' => '0.00',
                'line_total' => $quote['base'],
            ]);

            return $order->load('items', 'customer');
        });

        $this->notifyAdminsAfterCommit(
            'order_created',
            OrderCreatedNotification::class,
            $order,
            'سفارش جدید ثبت شد: '.$order->order_number,
            'سفارش «'.$product->name.'» به مبلغ '.$order->total_amount.' '.$order->getCurrency().' توسط '.($user?->name ?? $identity['name']).' ثبت شد.'
        );

        return $order;
    }

    /**
     * Immutable snapshot of the selection and every unit price at order time.
     *
     * @param  array<string, mixed>  $calculation
     * @return array<string, mixed>
     */
    public function buildSnapshot(PricingPlan $plan, ?PricingPeriod $period, array $calculation): array
    {
        return [
            'product_name' => $plan->product?->name,
            'product_slug' => $plan->product?->slug,
            'calculator_type' => $plan->product?->calculator_type,
            'plan' => [
                'id' => (int) $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'level' => $plan->level,
                'type' => $plan->type,
            ],
            'period' => $period ? [
                'id' => (int) $period->id,
                'name' => $period->label(),
                'months' => $period->months,
                'free_months' => $period->free_months,
                'billed_months' => $period->billedMonths(),
            ] : null,
            'modules' => collect($calculation['items'])
                ->filter(fn ($item) => in_array($item['type'], ['module', 'base'], true))
                ->map(fn ($item) => [
                    'id' => isset($item['id']) ? (int) $item['id'] : null,
                    'type' => $item['type'] ?? null,
                    'name' => $item['name'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'list_price' => $item['list_price'] ?? $item['unit_price'],
                    'discount_percent' => (int) ($item['discount_percent'] ?? 0),
                    'line_total' => $item['line_total'],
                ])->values()->all(),
            'module_ids' => collect($calculation['items'] ?? [])
                ->filter(fn ($item) => ($item['type'] ?? null) === 'module' && ! empty($item['id']))
                ->map(fn ($item) => (int) $item['id'])
                ->unique()
                ->values()
                ->all(),
            'options' => collect($calculation['option_details'] ?? [])
                ->filter(fn ($option) => (int) $option['quantity'] > 0)
                ->map(fn ($option, $id) => [
                    'id' => (int) $id,
                    'name' => $option['name'],
                    'quantity' => (int) $option['quantity'],
                    'unit_price' => $option['unit_price'],
                    'list_price' => $option['list_price'] ?? $option['unit_price'],
                    'discount_percent' => (int) ($option['discount_percent'] ?? 0),
                    'line_total' => $option['line_total'],
                ])->values()->all(),
            'currency' => $calculation['currency'],
            'totals' => [
                'subtotal' => $calculation['subtotal'],
                'modules_subtotal' => $calculation['modules_subtotal'] ?? null,
                'composition_discount' => $calculation['composition_discount'] ?? '0.00',
                'composition_discount_rule' => $calculation['composition_discount_rule'] ?? null,
                'promotion_discount' => $calculation['promotion_discount'],
                'concurrent_discount' => $calculation['concurrent_discount'],
                'period_discount' => $calculation['period_discount'],
                'discount_amount' => $calculation['discount_amount'],
                'tax_amount' => $calculation['tax_amount'],
                'total' => $calculation['total'],
                'tax_rate' => $calculation['tax_rate'],
            ],
        ];
    }

    private function generateOrderNumber(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $number = 'O-'.now()->format('Ymd').'-'.strtoupper(GeneralHelper::generateRandomCode(6, 'alphanumeric'));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return 'O-'.now()->format('YmdHis').'-'.strtoupper(GeneralHelper::generateRandomCode(6, 'alphanumeric'));
    }

    private function generateTrackingCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = strtoupper(\Illuminate\Support\Str::random(12));

            if (! Order::query()->where('tracking_code', $code)->exists()) {
                return $code;
            }
        }

        return strtoupper(\Illuminate\Support\Str::random(16));
    }

    /**
     * Fires the admin notification after the DB commit; any failure is logged
     * but never breaks the order/payment flow.
     */
    private function notifyAdminsAfterCommit(string $type, string $notificationClass, Order $order, string $title, string $message): void
    {
        DB::afterCommit(function () use ($type, $notificationClass, $order, $title, $message): void {
            try {
                $payload = (new $notificationClass($order))->toArray($order);
                $payload['type'] = $type;
                $payload['title'] = $title;
                $payload['message'] = $message;

                $admins = User::query()
                    ->whereHas('roles', fn ($query) => $query->whereIn('role_name', ['admin', 'مدیر']))
                    ->get();

                foreach ($admins as $admin) {
                    UserNotification::create([
                        'user_id' => $admin->id,
                        'type' => $type,
                        'title' => $title,
                        'message' => $message,
                        'data' => $payload['data'] ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('checkout notification failed', ['error' => $e->getMessage(), 'order' => $order->order_number]);
            }
        });
    }

    /**
     * The URL every calculator redirects to when the customer proceeds to
     * checkout; contains selections only — never prices.
     */
    public static function checkoutUrl(PricingPlan $plan, array $moduleIds = [], array $optionQuantities = [], ?int $periodMonths = null): string
    {
        $params = ['plan' => $plan->slug];

        if ($moduleIds !== []) {
            $params['modules'] = array_map('intval', $moduleIds);
        }

        if ($optionQuantities !== []) {
            $params['options'] = array_map('intval', $optionQuantities);
        }

        if ($periodMonths) {
            $params['period'] = (int) $periodMonths;
        }

        return route('checkout', $params);
    }
}
