<?php

namespace Packages\Pricing\Services;

use Packages\Catalog\Models\Discount;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Validation\ValidationException;

/**
 * Calculates the price of a module based pricing plan (Sepidar style).
 *
 * Every amount is re-verified against the database; the client only sends
 * module ids and option quantities, never prices.
 *
 * Subscription periods: when a period is passed, items with billing_mode
 * "monthly" (and the plan base price) are repeated for the billed months of
 * the period (months - free months); one-time items stay unchanged.
 *
 * Module composition discounts are mutually exclusive and resolved by
 * ModuleCompositionDiscountResolver (package exact match → single-module →
 * tier). Plan promo/concurrent discounts are superseded by that engine.
 * Period and coupon discounts still apply after the composition discount.
 */
class ModulePricingService
{
    public const SCALE = 2;

    public function __construct(
        protected ?ModuleCompositionDiscountResolver $compositionDiscountResolver = null
    ) {
        $this->compositionDiscountResolver ??= new ModuleCompositionDiscountResolver;
    }

    /**
     * @param  array<int, int|string>  $moduleIds
     * @param  array<int|string, int|string>  $optionQuantities  option_id => quantity
     * @return array{
     *   items: array<int, array{type: string, id: int|null, name: string, description: string|null, quantity: int, unit_price: string, list_price?: string, discount_percent?: string, line_total: string, is_required: bool, is_promo_excluded: bool, billing_mode: string}>,
     *   subtotal: string,
     *   promotion_discount: string,
     *   promotion_applied: bool,
     *   concurrent_discount: string,
     *   concurrent_applied: bool,
     *   period_discount: string,
     *   discount_amount: string,
     *   tax_amount: string,
     *   total: string,
     *   tax_rate: array{id: int, name: string, rate: string}|null,
     *   discount: array|null,
     *   currency: string,
     *   module_ids: array<int, int>,
     *   disabled_modules: array<int, array<int, string>>,
     *   option_quantities: array<int, int>,
     *   option_details: array<int, array{name: string, quantity: int, unit_price: string, list_price?: string, discount_percent?: string, line_total: string, available: bool, required_module: string|null, billing_mode: string}>,
     *   system_sum: string,
     *   period: array{id: int, name: string, months: int, free_months: int, billed_months: int, discount_percent: string}|null,
     *   recurring_total: string,
     *   one_time_total: string,
     *   effective_monthly: string
     * }
     *
     * @throws ValidationException
     */
    public function calculate(
        PricingPlan $plan,
        array $moduleIds = [],
        array $optionQuantities = [],
        ?string $discountCode = null,
        ?int $taxRateId = null,
        bool $applyConcurrent = false,
        $date = null,
        ?PricingPeriod $period = null
    ): array {
        $date = $date ?? today();

        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => 'این طرح قیمت‌گذاری غیرفعال است.',
            ]);
        }

        $period = $this->resolvePeriod($plan, $period);
        $billedMonths = $period ? $period->billedMonths() : 1;

        $modules = $plan->modules()->where('is_active', true)->get();
        $modulesById = $modules->keyBy('id');

        $requested = array_map('intval', array_values($moduleIds));
        $selected = [];

        foreach ($modules as $module) {
            if ($module->isSelectedByDefault() || in_array((int) $module->id, $requested, true)) {
                $selected[(int) $module->id] = $module;
            }
        }

        $this->assertPrerequisites($selected, $modulesById);

        $selectedIds = array_keys($selected);
        $disabledModules = [];

        foreach ($modules as $module) {
            $blockerIds = array_values(array_intersect($module->disabledByModuleIds(), $selectedIds));

            if ($blockerIds === []) {
                continue;
            }

            $blockerNames = [];

            foreach ($blockerIds as $blockerId) {
                $blockerNames[] = $modulesById->get($blockerId)?->name ?? 'ماژول انتخاب‌شده';
            }

            $disabledModules[(int) $module->id] = array_values(array_unique($blockerNames));
        }

        $items = [];
        $subtotal = '0.00';
        $promotionBase = '0.00';
        $systemSum = '0.00';
        $recurringTotal = '0.00';
        $oneTimeTotal = '0.00';

        // In subscription periods the plan base price is a monthly fee.
        $baseIsRecurring = $period !== null;

        if (bccomp((string) $plan->base_price, '0', self::SCALE) > 0) {
            $baseUnit = (string) bcadd((string) $plan->base_price, '0', self::SCALE);
            $baseQuantity = $baseIsRecurring ? $billedMonths : 1;
            $baseLine = bcmul($baseUnit, (string) $baseQuantity, self::SCALE);
            $items[] = [
                'type' => 'base',
                'id' => null,
                'name' => $baseIsRecurring ? 'هسته نرم‌افزار (ماهانه)' : 'هسته نرم‌افزار',
                'description' => $plan->name,
                'quantity' => $baseQuantity,
                'unit_price' => $baseUnit,
                'line_total' => $baseLine,
                'is_required' => true,
                'is_promo_excluded' => false,
                'billing_mode' => $baseIsRecurring ? PricingPlan::BILLING_MONTHLY : PricingPlan::BILLING_ONE_TIME,
            ];
            $subtotal = bcadd($subtotal, $baseLine, self::SCALE);
            $promotionBase = bcadd($promotionBase, $baseLine, self::SCALE);

            if ($baseIsRecurring) {
                $recurringTotal = bcadd($recurringTotal, $baseLine, self::SCALE);
            } else {
                $oneTimeTotal = bcadd($oneTimeTotal, $baseLine, self::SCALE);
            }
        }

        $modulesSubtotal = '0.00';

        foreach ($selected as $module) {
            $listPrice = (string) bcadd((string) $module->price, '0', self::SCALE);
            // Line prices stay at list; composition discount is applied once below.
            $unitPrice = $listPrice;
            $isRecurring = $module->isRecurring() && $period !== null;
            $lineTotal = $isRecurring
                ? bcmul($unitPrice, (string) $billedMonths, self::SCALE)
                : $unitPrice;
            $items[] = [
                'type' => 'module',
                'id' => (int) $module->id,
                'name' => $module->name,
                'description' => $module->description,
                'quantity' => $isRecurring ? $billedMonths : 1,
                'unit_price' => $unitPrice,
                'list_price' => $listPrice,
                'discount_percent' => '0',
                'line_total' => $lineTotal,
                'is_required' => (bool) $module->is_required,
                'is_promo_excluded' => (bool) $module->is_promo_excluded,
                'billing_mode' => $isRecurring ? PricingPlan::BILLING_MONTHLY : PricingPlan::BILLING_ONE_TIME,
            ];
            $subtotal = bcadd($subtotal, $lineTotal, self::SCALE);
            $modulesSubtotal = bcadd($modulesSubtotal, $lineTotal, self::SCALE);

            if ($isRecurring) {
                $recurringTotal = bcadd($recurringTotal, $lineTotal, self::SCALE);
            } else {
                $oneTimeTotal = bcadd($oneTimeTotal, $lineTotal, self::SCALE);
            }

            if ($module->category === PricingPlan::CATEGORY_SYSTEM) {
                $systemSum = bcadd($systemSum, $lineTotal, self::SCALE);
            }

            $promotionBase = bcadd($promotionBase, $lineTotal, self::SCALE);
        }

        $validOptionQuantities = [];
        $optionDetails = [];
        $options = $plan->options()->where('is_active', true)->get();

        foreach ($options as $option) {
            $requiredModule = $option->required_module_id
                ? $modulesById->get((int) $option->required_module_id)
                : null;
            $available = ! $option->required_module_id || isset($selected[(int) $option->required_module_id]);

            $raw = $optionQuantities[$option->id] ?? null;
            $quantity = $raw === null ? 0 : $option->clampQuantity((int) $raw);

            if (! $available) {
                $quantity = 0;
            }

            $validOptionQuantities[(int) $option->id] = $quantity;

            $optionIsRecurring = $option->isRecurring() && $period !== null
                && ! $option->isSystemSumMultiplier();
            $listPrice = $option->isSystemSumMultiplier()
                ? $systemSum
                : $option->unitPriceFor($period);
            $unitPrice = $option->applyDiscountPercent($listPrice);
            $discountPercent = (string) max(0, min(100, (int) ($option->discount_percent ?? 0)));

            if ($optionIsRecurring) {
                $listPrice = bcmul($listPrice, (string) $billedMonths, self::SCALE);
                $unitPrice = bcmul($unitPrice, (string) $billedMonths, self::SCALE);
            }

            $lineTotal = $quantity > 0
                ? bcmul($unitPrice, (string) $quantity, self::SCALE)
                : '0.00';

            $optionDetails[(int) $option->id] = [
                'name' => $option->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'list_price' => $listPrice,
                'discount_percent' => $discountPercent,
                'line_total' => $lineTotal,
                'available' => $available,
                'required_module' => $requiredModule?->name,
                'billing_mode' => $optionIsRecurring ? PricingPlan::BILLING_MONTHLY : PricingPlan::BILLING_ONE_TIME,
            ];

            if ($quantity < 1) {
                continue;
            }

            $items[] = [
                'type' => 'option',
                'id' => (int) $option->id,
                'name' => $option->name,
                'description' => $option->unit_label,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'list_price' => $listPrice,
                'discount_percent' => $discountPercent,
                'line_total' => $lineTotal,
                'is_required' => false,
                'is_promo_excluded' => false,
                'billing_mode' => $optionIsRecurring ? PricingPlan::BILLING_MONTHLY : PricingPlan::BILLING_ONE_TIME,
            ];
            $subtotal = bcadd($subtotal, $lineTotal, self::SCALE);
            $promotionBase = bcadd($promotionBase, $lineTotal, self::SCALE);

            if ($optionIsRecurring) {
                $recurringTotal = bcadd($recurringTotal, $lineTotal, self::SCALE);
            } else {
                $oneTimeTotal = bcadd($oneTimeTotal, $lineTotal, self::SCALE);
            }
        }

        $plan->loadMissing(['packages.modules', 'discountTiers']);
        $compositionRule = $this->compositionDiscountResolver->resolve($plan, $selected);
        $compositionPercent = (int) ($compositionRule['percent'] ?? 0);
        $compositionDiscount = $compositionPercent > 0
            ? $this->percentOf($modulesSubtotal, (string) $compositionPercent)
            : '0.00';
        $compositionDiscount = $this->capAt($compositionDiscount, $modulesSubtotal);

        // Legacy plan promo / concurrent fields are superseded by the composition engine
        // so that only one module-composition discount can apply.
        $promotionApplied = false;
        $promotionDiscount = '0.00';
        $concurrentApplied = false;
        $concurrentDiscount = '0.00';

        $discountAmount = '0.00';
        $discountInfo = null;
        $afterPromotions = bcsub($subtotal, $compositionDiscount, self::SCALE);
        $afterPromotions = $this->capAt($afterPromotions, $subtotal);

        // Optional percent discount of the subscription period itself
        // (e.g. a period-level promotional rule configured by the admin).
        $periodDiscount = '0.00';

        if ($period && bccomp((string) $period->discount_percent, '0', 4) > 0) {
            $periodDiscount = $this->capAt(
                $this->percentOf($afterPromotions, (string) $period->discount_percent),
                $afterPromotions
            );
        }

        $afterPeriodDiscount = bcsub($afterPromotions, $periodDiscount, self::SCALE);

        if ($discountCode) {
            $discount = Discount::where('code', $discountCode)
                ->where('is_active', true)
                ->effectiveOn($date)
                ->first();

            if (! $discount) {
                throw ValidationException::withMessages([
                    'discount_code' => 'کد تخفیف معتبر یا فعال نیست.',
                ]);
            }

            if (! $discount->isApplicableTo((float) $afterPeriodDiscount)) {
                throw ValidationException::withMessages([
                    'discount_code' => 'مبلغ سفارش برای استفاده از این تخفیف کافی نیست.',
                ]);
            }

            if (! $discount->hasUsageRemaining()) {
                throw ValidationException::withMessages([
                    'discount_code' => 'محدودیت استفاده از این کد تخفیف به پایان رسیده است.',
                ]);
            }

            if ($discount->type === 'percentage') {
                $discountAmount = $this->percentOf($afterPeriodDiscount, (string) $discount->value);
            } else {
                $discountAmount = bccomp((string) $discount->value, $afterPeriodDiscount, self::SCALE) > 0
                    ? $afterPeriodDiscount
                    : (string) $discount->value;
            }

            if ($discount->max_discount_amount !== null
                && bccomp($discountAmount, (string) $discount->max_discount_amount, self::SCALE) > 0) {
                $discountAmount = (string) $discount->max_discount_amount;
            }

            $discountInfo = [
                'code' => $discount->code,
                'type' => $discount->type,
                'value' => (string) $discount->value,
                'amount' => $discountAmount,
            ];
        }

        $taxable = bcsub($afterPeriodDiscount, $discountAmount, self::SCALE);
        $taxable = $this->capAt($taxable, $subtotal);
        $taxInfo = null;
        $taxAmount = '0.00';

        $resolvedTaxRateId = $taxRateId ?: ($plan->tax_rate_id ? (int) $plan->tax_rate_id : null);

        if ($resolvedTaxRateId) {
            $taxRate = TaxRate::where('id', $resolvedTaxRateId)
                ->where('is_active', true)
                ->effectiveOn($date)
                ->first();

            if ($taxRate) {
                $taxAmount = $this->percentOf($taxable, (string) $taxRate->rate);
                $taxInfo = [
                    'id' => (int) $taxRate->id,
                    'name' => $taxRate->name,
                    'rate' => (string) $taxRate->rate,
                ];
            }
        }

        $total = bcadd($taxable, $taxAmount, self::SCALE);

        $periodInfo = null;

        if ($period) {
            $periodInfo = [
                'id' => (int) $period->id,
                'name' => $period->label(),
                'months' => (int) $period->months,
                'free_months' => (int) $period->free_months,
                'billed_months' => $billedMonths,
                'discount_percent' => (string) $period->discount_percent,
            ];
        }

        $effectiveMonthly = $period
            ? bcdiv($total, (string) $period->months, self::SCALE)
            : $total;

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'modules_subtotal' => $modulesSubtotal,
            'composition_discount' => $compositionDiscount,
            'composition_discount_rule' => $compositionRule,
            'promotion_discount' => $promotionDiscount,
            'promotion_applied' => $promotionApplied,
            'concurrent_discount' => $concurrentDiscount,
            'concurrent_applied' => $concurrentApplied,
            'period_discount' => $periodDiscount,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'tax_rate' => $taxInfo,
            'discount' => $discountInfo,
            'currency' => $plan->currency ?: 'ریال',
            'module_ids' => array_keys($selected),
            'disabled_modules' => $disabledModules,
            'option_quantities' => $validOptionQuantities,
            'option_details' => $optionDetails,
            'system_sum' => $systemSum,
            'period' => $periodInfo,
            'recurring_total' => $recurringTotal,
            'one_time_total' => $oneTimeTotal,
            'effective_monthly' => $effectiveMonthly,
        ];
    }

    /**
     * Validates the given period against the plan; returns null when the plan
     * is sold without a subscription period.
     */
    private function resolvePeriod(PricingPlan $plan, ?PricingPeriod $period): ?PricingPeriod
    {
        if ($period === null) {
            return null;
        }

        if ((int) $period->pricing_plan_id !== (int) $plan->id || ! $period->is_active) {
            throw ValidationException::withMessages([
                'period' => 'دوره اشتراک انتخاب‌شده برای این طرح معتبر نیست.',
            ]);
        }

        return $period;
    }

    /**
     * Return the active modules grouped by category for rendering.
     *
     * @return array<string, array<int, PricingModule>>
     */
    public function groupedModules(PricingPlan $plan): array
    {
        $grouped = [];

        foreach (PricingPlan::CATEGORIES as $key => $label) {
            $grouped[$key] = [];
        }

        foreach ($plan->modules()->where('is_active', true)->get() as $module) {
            $grouped[$module->category][] = $module;
        }

        return array_filter($grouped, fn ($modules) => count($modules) > 0);
    }

    /**
     * @return array<int, PricingOption>
     */
    public function activeOptions(PricingPlan $plan)
    {
        return $plan->options()->where('is_active', true)->get()->all();
    }

    /**
     * @param  array<int, PricingModule>  $selected
     * @param  \Illuminate\Support\Collection<int, PricingModule>  $modulesById
     *
     * @throws ValidationException
     */
    private function assertPrerequisites(array $selected, $modulesById): void
    {
        foreach ($selected as $module) {
            $missing = [];

            foreach ($module->prerequisiteGroups() as $group) {
                $satisfied = false;

                foreach ($group as $prerequisiteId) {
                    if (isset($selected[$prerequisiteId])) {
                        $satisfied = true;

                        break;
                    }
                }

                if ($satisfied) {
                    continue;
                }

                $names = [];

                foreach ($group as $prerequisiteId) {
                    $names[] = $modulesById->get($prerequisiteId)?->name ?? 'پیش‌نیاز انتخاب‌نشده';
                }

                $missing[] = implode(' یا ', $names);
            }

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'module_selection' => 'برای انتخاب «'.$module->name.'» ابتدا این موارد را انتخاب کنید: '.implode('، ', $missing),
                ]);
            }
        }
    }

    /**
     * Same rounding the calculator uses for tax: (amount × percent) / 100 at SCALE 2.
     */
    public function taxAmount(string $amount, string $percent): string
    {
        return $this->percentOf($amount, $percent);
    }

    private function percentOf(string $amount, string $percent): string
    {
        if (bccomp($percent, '0', 4) <= 0) {
            return '0.00';
        }

        return bcdiv(bcmul($amount, $percent, 4), '100', self::SCALE);
    }

    private function capAt(string $amount, string $maximum): string
    {
        if (bccomp($amount, '0', self::SCALE) < 0) {
            return '0.00';
        }

        if (bccomp($amount, $maximum, self::SCALE) > 0) {
            return (string) bcadd($maximum, '0', self::SCALE);
        }

        return $amount;
    }
}
