<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SoftwareDocuments\InstantProformaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;
use Packages\Pricing\Models\PricingDiscountTier;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingPackage;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Services\ModuleCompositionDiscountResolver;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Sales\Services\CheckoutService;
use Tests\TestCase;

class ModuleCompositionDiscountTest extends TestCase
{
    use RefreshDatabase;

    private function makePlan(): array
    {
        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سپیدار ترکیب تخفیف',
            'slug' => 'sepidar-composition',
            'base_price' => 0,
            'is_active' => true,
        ]);

        $tax = TaxRate::create([
            'name' => 'مالیات ۱۰٪',
            'rate' => 10,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $plan = PricingPlan::create([
            'product_id' => $product->id,
            'tax_rate_id' => $tax->id,
            'name' => 'طرح ترکیب',
            'slug' => 'composition-plan',
            'currency' => 'ریال',
            'base_price' => 0,
            'discount_percent' => 50,
            'promo_is_active' => true,
            'concurrent_discount_percent' => 40,
            'concurrent_discount_amount' => 0,
            'is_active' => true,
        ]);

        $a = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول A',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 100000000,
            'discount_percent' => 10,
            'is_required' => false,
            'is_active' => true,
        ]);
        $b = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول B',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 200000000,
            'discount_percent' => 30,
            'is_required' => false,
            'is_active' => true,
        ]);
        $c = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول C',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 300000000,
            'discount_percent' => 0,
            'is_required' => false,
            'is_active' => true,
        ]);
        $d = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول D',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 400000000,
            'discount_percent' => 0,
            'is_required' => false,
            'is_active' => true,
        ]);
        $e = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول E',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 500000000,
            'discount_percent' => 0,
            'is_required' => false,
            'is_active' => true,
        ]);
        $f = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'ماژول F',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 600000000,
            'discount_percent' => 0,
            'is_required' => false,
            'is_active' => true,
        ]);

        $package = PricingPackage::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'بسته AB',
            'discount_percent' => 25,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $package->modules()->sync([$a->id, $b->id]);

        $package2 = PricingPackage::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'بسته CDE',
            'discount_percent' => 18,
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $package2->modules()->sync([$c->id, $d->id, $e->id]);

        PricingDiscountTier::create([
            'pricing_plan_id' => $plan->id,
            'min_modules' => 2,
            'max_modules' => 5,
            'discount_percent' => 15,
            'is_active' => true,
        ]);
        PricingDiscountTier::create([
            'pricing_plan_id' => $plan->id,
            'min_modules' => 6,
            'max_modules' => 10,
            'discount_percent' => 20,
            'is_active' => true,
        ]);
        PricingDiscountTier::create([
            'pricing_plan_id' => $plan->id,
            'min_modules' => 11,
            'max_modules' => null,
            'discount_percent' => 25,
            'is_active' => true,
        ]);

        return compact('plan', 'a', 'b', 'c', 'd', 'e', 'f', 'package', 'package2');
    }

    public function test_single_module_uses_dedicated_discount_only(): void
    {
        ['plan' => $plan, 'a' => $a] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$a->id]);

        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_SINGLE_MODULE, $result['composition_discount_rule']['type']);
        $this->assertSame(10, $result['composition_discount_rule']['percent']);
        $this->assertSame('100000000.00', $result['subtotal']);
        $this->assertSame('10000000.00', $result['composition_discount']);
        $this->assertSame('0.00', $result['promotion_discount']);
        $this->assertSame('0.00', $result['concurrent_discount']);
        // 90M + 10% tax
        $this->assertSame('99000000.00', $result['total']);
    }

    public function test_exact_package_match_wins_over_module_and_tier_discounts(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$b->id, $a->id]); // order independent

        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_PACKAGE, $result['composition_discount_rule']['type']);
        $this->assertSame(25, $result['composition_discount_rule']['percent']);
        $this->assertSame('بسته AB', $result['composition_discount_rule']['package_name']);
        $this->assertSame('300000000.00', $result['subtotal']); // 100+200
        $this->assertSame('75000000.00', $result['composition_discount']); // 25% of 300
        foreach ($result['items'] as $item) {
            if ($item['type'] === 'module') {
                $this->assertSame('0', $item['discount_percent']);
                $this->assertSame($item['list_price'], $item['unit_price']);
            }
        }
    }

    public function test_identical_packages_prefer_highest_discount_percent(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b, 'package' => $package] = $this->makePlan();

        $weaker = PricingPackage::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'بسته AB ضعیف',
            'discount_percent' => 12,
            'is_active' => true,
            'sort_order' => 0, // preferred sort, but lower percent must lose
        ]);
        $weaker->modules()->sync([$a->id, $b->id]);

        $package->update(['discount_percent' => 28, 'sort_order' => 9]);

        $result = app(ModulePricingService::class)->calculate($plan, [$a->id, $b->id]);

        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_PACKAGE, $result['composition_discount_rule']['type']);
        $this->assertSame(28, $result['composition_discount_rule']['percent']);
        $this->assertSame((int) $package->id, $result['composition_discount_rule']['package_id']);
        $this->assertSame('بسته AB', $result['composition_discount_rule']['package_name']);
        $this->assertSame('84000000.00', $result['composition_discount']); // 28% of 300M
    }

    public function test_instant_proforma_recalculates_and_ignores_tampered_amounts(): void
    {
        ['plan' => $plan, 'a' => $a] = $this->makePlan();
        User::factory()->create();

        $honest = app(ModulePricingService::class)->calculate($plan, [$a->id]);
        $tampered = $honest;
        $tampered['composition_discount'] = '999999999.00';
        $tampered['total'] = '1.00';
        $tampered['items'][0]['unit_price'] = '1.00';
        $tampered['items'][0]['line_total'] = '1.00';

        $quote = app(InstantProformaService::class)->createQuoteFromCalculation(
            $plan,
            $tampered,
            [
                'name' => 'علی محمدی',
                'mobile' => '09123456789',
                'email' => null,
                'company' => null,
            ]
        );

        $this->assertSame($honest['subtotal'], (string) $quote->subtotal);
        $this->assertSame($honest['composition_discount'], (string) $quote->discount_amount);
        $this->assertSame($honest['total'], (string) $quote->total_amount);
        $this->assertNotSame('1.00', (string) $quote->items()->first()->line_total);
    }

    public function test_editing_rules_after_order_does_not_change_snapshot(): void
    {
        ['plan' => $plan, 'a' => $a, 'package' => $package] = $this->makePlan();

        $order = app(CheckoutService::class)->createOrder(
            $plan->slug,
            [$a->id],
            [],
            null,
            [
                'name' => 'علی محمدی',
                'mobile' => '09123456780',
                'type' => 'individual',
                'national_id' => '0013542419',
                'company' => null,
                'company_national_id' => null,
                'address' => 'کرمان، خیابان شهید بهشتی، پلاک ۱۲',
                'postal_code' => '7613654111',
            ],
            null
        );

        $frozenDiscount = (string) $order->discount_amount;
        $frozenTotal = (string) $order->total_amount;
        $frozenRule = $order->snapshot['totals']['composition_discount_rule'];

        $a->update(['discount_percent' => 90]);
        $package->update(['is_active' => false, 'discount_percent' => 99]);
        PricingDiscountTier::query()->update(['is_active' => false]);

        $order->refresh();

        $this->assertSame($frozenDiscount, (string) $order->discount_amount);
        $this->assertSame($frozenTotal, (string) $order->total_amount);
        $this->assertSame($frozenRule, $order->snapshot['totals']['composition_discount_rule']);
        $this->assertSame(10, $order->snapshot['totals']['composition_discount_rule']['percent']);
    }

    public function test_package_plus_extra_module_falls_back_to_tier(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b, 'c' => $c] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$a->id, $b->id, $c->id]);

        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_TIER, $result['composition_discount_rule']['type']);
        $this->assertSame(15, $result['composition_discount_rule']['percent']);
        $this->assertSame(3, $result['composition_discount_rule']['module_count']);
        $this->assertSame('600000000.00', $result['subtotal']);
        $this->assertSame('90000000.00', $result['composition_discount']);
    }

    public function test_multi_module_without_package_uses_tier(): void
    {
        ['plan' => $plan, 'a' => $a, 'c' => $c] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$a->id, $c->id]);

        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_TIER, $result['composition_discount_rule']['type']);
        $this->assertSame(15, $result['composition_discount_rule']['percent']);
    }

    public function test_crossing_tier_boundaries_updates_percent(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b, 'c' => $c, 'd' => $d, 'e' => $e, 'f' => $f] = $this->makePlan();

        // 2 modules that are NOT package AB (use a+c) → 15%
        $two = app(ModulePricingService::class)->calculate($plan, [$a->id, $c->id]);
        $this->assertSame(15, $two['composition_discount_rule']['percent']);

        // 6 modules → 20%
        $six = app(ModulePricingService::class)->calculate($plan, [$a->id, $b->id, $c->id, $d->id, $e->id, $f->id]);
        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_TIER, $six['composition_discount_rule']['type']);
        $this->assertSame(20, $six['composition_discount_rule']['percent']);
        $this->assertSame(6, $six['composition_discount_rule']['module_count']);
    }

    public function test_removing_module_from_exact_package_cancels_package_discount(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b] = $this->makePlan();

        $exact = app(ModulePricingService::class)->calculate($plan, [$a->id, $b->id]);
        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_PACKAGE, $exact['composition_discount_rule']['type']);

        $onlyA = app(ModulePricingService::class)->calculate($plan, [$a->id]);
        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_SINGLE_MODULE, $onlyA['composition_discount_rule']['type']);
        $this->assertSame(10, $onlyA['composition_discount_rule']['percent']);
    }

    public function test_multiple_packages_match_only_exact_set(): void
    {
        ['plan' => $plan, 'c' => $c, 'd' => $d, 'e' => $e] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$e->id, $c->id, $d->id]);
        $this->assertSame(ModuleCompositionDiscountResolver::TYPE_PACKAGE, $result['composition_discount_rule']['type']);
        $this->assertSame('بسته CDE', $result['composition_discount_rule']['package_name']);
        $this->assertSame(18, $result['composition_discount_rule']['percent']);
    }

    public function test_never_stacks_composition_with_legacy_promo_or_concurrent(): void
    {
        ['plan' => $plan, 'a' => $a, 'b' => $b] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [$a->id, $b->id], [], null, null, true);

        $this->assertSame('75000000.00', $result['composition_discount']);
        $this->assertSame('0.00', $result['promotion_discount']);
        $this->assertSame('0.00', $result['concurrent_discount']);
        $this->assertFalse($result['promotion_applied']);
        $this->assertFalse($result['concurrent_applied']);
    }

    public function test_order_snapshot_preserves_composition_discount_rule(): void
    {
        ['plan' => $plan, 'a' => $a] = $this->makePlan();

        $order = app(CheckoutService::class)->createOrder(
            $plan->slug,
            [$a->id],
            [],
            null,
            [
                'name' => 'علی محمدی',
                'mobile' => '09123456789',
                'type' => 'individual',
                'national_id' => '0013542419',
                'company' => null,
                'company_national_id' => null,
                'address' => 'کرمان، خیابان شهید بهشتی، پلاک ۱۲',
                'postal_code' => '7613654111',
            ],
            null
        );

        $this->assertSame('10000000.00', $order->discount_amount);
        $this->assertSame(
            ModuleCompositionDiscountResolver::TYPE_SINGLE_MODULE,
            $order->snapshot['totals']['composition_discount_rule']['type']
        );
        $this->assertSame(10, $order->snapshot['totals']['composition_discount_rule']['percent']);
        $this->assertSame('10000000.00', $order->snapshot['totals']['composition_discount']);
    }
}
