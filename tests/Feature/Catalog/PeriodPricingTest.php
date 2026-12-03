<?php

namespace Tests\Feature\Catalog;

use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Pricing\Services\ModulePricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeriodPricingTest extends TestCase
{
    use RefreshDatabase;

    private function makePlan(array $overrides = []): PricingPlan
    {
        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ابری تست',
            'slug' => 'cloud-test-'.uniqid(),
            'base_price' => 0,
            'is_active' => true,
        ]);

        return PricingPlan::create(array_merge([
            'product_id' => $product->id,
            'name' => 'پلن تست',
            'slug' => 'plan-test-'.uniqid(),
            'currency' => 'تومان',
            'base_price' => 0,
            'is_active' => true,
        ], $overrides));
    }

    private function makeModule(PricingPlan $plan, string $code, float $price, string $billingMode = 'monthly', array $extra = []): PricingModule
    {
        return PricingModule::create(array_merge([
            'pricing_plan_id' => $plan->id,
            'name' => $code,
            'code' => $code,
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => $price,
            'billing_mode' => $billingMode,
            'is_required' => false,
            'is_active' => true,
        ], $extra));
    }

    public function test_monthly_items_are_multiplied_by_billed_months(): void
    {
        $plan = $this->makePlan();
        $accounting = $this->makeModule($plan, 'accounting', 1000000);
        $install = $this->makeModule($plan, 'install', 5000000, 'one_time');

        $period = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۱۲ ماهه',
            'months' => 12,
            'free_months' => 2,
            'is_active' => true,
        ]);

        $result = app(ModulePricingService::class)->calculate(
            $plan,
            [$accounting->id, $install->id],
            [],
            null,
            null,
            false,
            null,
            $period
        );

        // Monthly: 1,000,000 × 10 billed months = 10,000,000; one-time stays 5,000,000.
        $this->assertSame('15000000.00', $result['subtotal']);
        $this->assertSame('10000000.00', $result['recurring_total']);
        $this->assertSame('5000000.00', $result['one_time_total']);
        $this->assertSame('15000000.00', $result['total']);

        // Effective monthly = total / 12.
        $this->assertSame('1250000.00', $result['effective_monthly']);

        $periodInfo = $result['period'];
        $this->assertSame(12, $periodInfo['months']);
        $this->assertSame(2, $periodInfo['free_months']);
        $this->assertSame(10, $period_info_billed = $periodInfo['billed_months']);
    }

    public function test_without_period_behaviour_is_unchanged(): void
    {
        $plan = $this->makePlan();
        $module = $this->makeModule($plan, 'accounting', 1000000);

        $result = app(ModulePricingService::class)->calculate($plan, [$module->id]);

        $this->assertSame('1000000.00', $result['total']);
        $this->assertNull($result['period']);
        $this->assertSame('1000000.00', $result['effective_monthly']);
    }

    public function test_period_discount_percent_applies_before_tax(): void
    {
        $plan = $this->makePlan();
        $module = $this->makeModule($plan, 'accounting', 1000000);

        $period = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۶ ماهه',
            'months' => 6,
            'free_months' => 0,
            'discount_percent' => 10,
            'is_active' => true,
        ]);

        $result = app(ModulePricingService::class)->calculate($plan, [$module->id], [], null, null, false, null, $period);

        // 1,000,000 × 6 = 6,000,000 → 10% period discount = 600,000
        $this->assertSame('600000.00', $result['period_discount']);
        $this->assertSame('5400000.00', $result['total']);
    }

    public function test_plan_base_price_is_monthly_in_subscription_periods(): void
    {
        $plan = $this->makePlan(['base_price' => 2000000]);
        $period = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۶ ماهه',
            'months' => 6,
            'free_months' => 0,
            'is_active' => true,
        ]);

        $result = app(ModulePricingService::class)->calculate($plan, [], [], null, null, false, null, $period);

        // Base price 2,000,000 monthly × 6 months.
        $this->assertSame('12000000.00', $result['subtotal']);
        $this->assertSame('12000000.00', $result['recurring_total']);
    }

    public function test_option_period_price_override_is_used(): void
    {
        $plan = $this->makePlan();
        $module = $this->makeModule($plan, 'accounting', 1000000);

        $six = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۶ ماهه',
            'months' => 6,
            'is_active' => true,
        ]);
        $twelve = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۱۲ ماهه',
            'months' => 12,
            'free_months' => 2,
            'is_active' => true,
        ]);

        $option = PricingOption::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'کاربر اضافه',
            'type' => PricingOption::TYPE_PER_USER,
            'unit_label' => 'کاربر',
            'unit_price' => 1000000,
            'billing_mode' => 'monthly',
            'min_quantity' => 0,
            'max_quantity' => 4,
            'is_active' => true,
        ]);

        // Override: the 12-month period charges 900,000 per user per month.
        $option->periodPrices()->create([
            'pricing_period_id' => $twelve->id,
            'unit_price' => 900000,
        ]);

        $service = app(ModulePricingService::class);

        $sixResult = $service->calculate($plan, [$module->id], [$option->id => 2], null, null, false, null, $six);
        // 6,000,000 + 2 users × 1,000,000 × 6 = 18,000,000
        $this->assertSame('18000000.00', $sixResult['total']);

        $twelveResult = $service->calculate($plan, [$module->id], [$option->id => 2], null, null, false, null, $twelve);
        // Module 1,000,000 × 10 billed months + 2 users × 900,000 × 10 = 10,000,000 + 18,000,000
        $this->assertSame('28000000.00', $twelveResult['total']);
    }

    public function test_period_of_another_plan_is_rejected(): void
    {
        $plan = $this->makePlan();
        $otherPlan = $this->makePlan();

        $period = PricingPeriod::create([
            'pricing_plan_id' => $otherPlan->id,
            'name' => '۶ ماهه',
            'months' => 6,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);

        app(ModulePricingService::class)->calculate($plan, [], [], null, null, false, null, $period);
    }

    public function test_free_months_cannot_exceed_period_months_in_billed_calculation(): void
    {
        $plan = $this->makePlan();
        $module = $this->makeModule($plan, 'accounting', 1000000);

        $period = PricingPeriod::create([
            'pricing_plan_id' => $plan->id,
            'name' => '۱۲ ماهه',
            'months' => 12,
            'free_months' => 11,
            'is_active' => true,
        ]);

        $result = app(ModulePricingService::class)->calculate($plan, [$module->id], [], null, null, false, null, $period);

        // Billed months never drops below one.
        $this->assertSame('1000000.00', $result['total']);
    }
}
