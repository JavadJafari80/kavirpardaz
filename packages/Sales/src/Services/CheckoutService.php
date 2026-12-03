<?php

namespace Packages\Sales\Services;

use App\Helpers\GeneralHelper;
use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Services\ModulePricingService;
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
    /** Iranian mobile: 09xxxxxxxxx (after digit normalisation). */
    private const MOBILE_PATTERN = '/^09\d{9}$/';

    public function __construct(private ModulePricingService $pricing) {}

    /**
     * Normalises a Persian/Arabic digit mobile number to its canonical form.
     * Returns null when the value is not a valid Iranian mobile number.
     */
    public function normalizeMobile(string $mobile): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', GeneralHelper::persianToEnglishNumbers(trim($mobile)));

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '989') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return preg_match(self::MOBILE_PATTERN, $digits) === 1 ? $digits : null;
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
     * @param  array{name: string, mobile: string, company?: ?string, national_id?: ?string}  $buyer
     */
    public function createOrder(
        string $planSlug,
        array $moduleIds,
        array $optionQuantities,
        ?int $periodMonths,
        array $buyer,
        ?User $user = null
    ): Order {
        $name = trim((string) ($buyer['name'] ?? ''));
        $mobile = $this->normalizeMobile((string) ($buyer['mobile'] ?? ''));
        $company = trim((string) ($buyer['company'] ?? '')) ?: null;
        $nationalId = trim((string) ($buyer['national_id'] ?? '')) ?: null;

        if ($name === '' || mb_strlen($name) < 3) {
            throw ValidationException::withMessages(['name' => 'نام و نام خانوادگی را کامل وارد کنید.']);
        }

        if ($mobile === null) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل معتبر نیست (مثال: ۰۹۱۲۳۴۵۶۷۸۹).']);
        }

        if ($nationalId !== null && ! preg_match('/^\d{10}$/', $nationalId)) {
            throw ValidationException::withMessages(['national_id' => 'شناسه ملی/کد اقتصادی باید ۱۰ رقم باشد.']);
        }

        $context = $this->buildContext($planSlug, $moduleIds, $optionQuantities, $periodMonths);
        $calculation = $context['calculation'];
        $plan = $context['plan'];
        $period = $context['period'];

        $order = DB::transaction(function () use ($plan, $period, $calculation, $mobile, $name, $company, $nationalId, $user) {
            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $mobile],
                ['full_name' => $name, 'type' => Customer::TYPE_INDIVIDUAL, 'status' => Customer::STATUS_ACTIVE]
            );

            if ($customer->trashed()) {
                $customer->restore();
            }

            if ($company) {
                $customer->fill(['company_name' => $company]);
            }

            if ($nationalId) {
                $customer->fill(['national_id' => $nationalId]);
            }

            if ($customer->isDirty()) {
                $customer->save();
            }

            $discountTotal = bcadd(bcadd($calculation['promotion_discount'], $calculation['concurrent_discount'], 2), bcadd($calculation['period_discount'], $calculation['discount_amount'], 2), 2);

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
                'buyer_name' => $name,
                'buyer_mobile' => $mobile,
                'buyer_company' => $company,
                'buyer_national_id' => $nationalId,
                'snapshot' => $this->buildSnapshot($plan, $period, $calculation),
            ]);

            foreach ($calculation['items'] as $item) {
                $order->items()->create([
                    'product_name_snapshot' => $item['name'],
                    'sku_snapshot' => $item['type'].'-'.($item['id'] ?? 'base'),
                    'quantity' => max(1, (int) $item['quantity']),
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => '0.00',
                    'line_total' => $item['line_total'],
                ]);
            }

            return $order->load('items', 'customer');
        });

        $this->notifyAdminsAfterCommit(
            'order_created',
            OrderCreatedNotification::class,
            $order,
            'سفارش جدید ثبت شد: '.$order->order_number,
            'سفارش «'.$plan->name.'» به مبلغ '.$order->total_amount.' '.$order->getCurrency().' توسط '.($user?->name ?? $name).' ثبت شد.'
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
                    'name' => $item['name'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ])->values()->all(),
            'options' => collect($calculation['option_details'] ?? [])
                ->filter(fn ($option) => (int) $option['quantity'] > 0)
                ->map(fn ($option, $id) => [
                    'id' => (int) $id,
                    'name' => $option['name'],
                    'quantity' => (int) $option['quantity'],
                    'unit_price' => $option['unit_price'],
                    'line_total' => $option['line_total'],
                ])->values()->all(),
            'currency' => $calculation['currency'],
            'totals' => [
                'subtotal' => $calculation['subtotal'],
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
