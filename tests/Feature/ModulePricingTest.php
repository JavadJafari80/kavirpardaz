<?php

namespace Tests\Feature;

use Packages\Pricing\Http\Livewire\Admin\PricingPlanManager;
use Packages\Pricing\Http\Livewire\Public\ModulePricing;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use Packages\Catalog\Models\Discount;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPackage;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use App\Models\Role;
use Packages\Catalog\Models\TaxRate;
use App\Models\User;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ModulePricingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Builds a deterministic plan that follows the Sepidar rules:
     * required accounting system, optional systems, a promo exclusion,
     * a concurrent trigger pair, OR prerequisite groups and the three
     * option types used by the reference calculator.
     */
    private function makePlan(): array
    {
        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'نرم‌افزار حسابداری سپیدار',
            'slug' => 'sepidar-test',
            'base_price' => 0,
            'is_active' => true,
        ]);

        $tax = TaxRate::create([
            'name' => 'مالیات بر ارزش افزوده ۱۰٪',
            'rate' => 10,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $plan = PricingPlan::create([
            'product_id' => $product->id,
            'tax_rate_id' => $tax->id,
            'name' => 'نرم‌افزار حسابداری سپیدار',
            'slug' => 'sepidar-test',
            'currency' => 'ریال',
            'base_price' => 0,
            'discount_percent' => 20,
            'promo_is_active' => false,
            'promo_label' => '۲۰٪ تخفیف پروموشن',
            'concurrent_discount_percent' => 0,
            'concurrent_discount_amount' => 260000000,
            'concurrent_discount_label' => 'تخفیف خرید همزمان پخش سرد و گرم',
            'is_active' => true,
        ]);

        $makeModule = function (string $name, string $category, int $price, array $groups = [], bool $required = false, bool $promoExcluded = false) use ($plan): PricingModule {
            return PricingModule::create([
                'pricing_plan_id' => $plan->id,
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'is_required' => $required,
                'prerequisite_ids' => $groups,
                'is_promo_excluded' => $promoExcluded,
                'is_active' => true,
            ]);
        };

        $required = $makeModule('سیستم حسابداری', PricingPlan::CATEGORY_SYSTEM, 340000000, [], true);
        $sales = $makeModule('سیستم مشتریان و فروش', PricingPlan::CATEGORY_SYSTEM, 700000000);
        $cold = $makeModule('سیستم پخش سرد', PricingPlan::CATEGORY_SYSTEM, 1300000000, [], false, true);
        $hot = $makeModule('سیستم پخش گرم', PricingPlan::CATEGORY_SYSTEM, 1300000000);
        $advanced = $makeModule('فروش پیشرفته', PricingPlan::CATEGORY_SUBSYSTEM, 400000000, [[$sales->id]]);
        $orA = $makeModule('ماژول الف', PricingPlan::CATEGORY_OPTIONAL_FEATURE, 100000000);
        $orB = $makeModule('ماژول ب', PricingPlan::CATEGORY_OPTIONAL_FEATURE, 100000000);
        $orGated = $makeModule('ماژول ج', PricingPlan::CATEGORY_OPTIONAL_FEATURE, 150000000, [[$orA->id, $orB->id]]);
        $mobile = $makeModule('زیر سیستم موبایل و تبلت سفارش گیری', PricingPlan::CATEGORY_SUBSYSTEM, 400000000);

        $plan->update([
            'concurrent_trigger_module_ids' => [$cold->id, $hot->id],
        ]);

        $userOption = PricingOption::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'تعداد کاربر',
            'type' => PricingOption::TYPE_FIXED,
            'unit_label' => 'کاربر',
            'unit_price' => 200000000,
            'min_quantity' => 0,
            'max_quantity' => 10,
            'default_quantity' => 0,
            'is_active' => true,
        ]);

        $companyOption = PricingOption::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'چند شرکت همزمان',
            'type' => PricingOption::TYPE_SYSTEM_SUM_MULTIPLIER,
            'unit_label' => 'شرکت',
            'unit_price' => 0,
            'min_quantity' => 0,
            'max_quantity' => 8,
            'default_quantity' => 0,
            'is_active' => true,
        ]);

        $mobileOption = PricingOption::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'تعداد کاربر اضافه موبایل و تبلت',
            'type' => PricingOption::TYPE_FIXED,
            'required_module_id' => $mobile->id,
            'unit_label' => 'کاربر',
            'unit_price' => 100000000,
            'min_quantity' => 0,
            'max_quantity' => 20,
            'default_quantity' => 0,
            'is_active' => true,
        ]);

        $package = PricingPackage::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'نرم‌افزار حسابداری بازرگانی',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $package->modules()->sync([$required->id, $sales->id]);

        return compact(
            'product',
            'tax',
            'plan',
            'required',
            'sales',
            'cold',
            'hot',
            'advanced',
            'orA',
            'orB',
            'orGated',
            'mobile',
            'userOption',
            'companyOption',
            'mobileOption',
            'package'
        );
    }

    private function makeAdminUser(): User
    {
        $role = Role::create(['role_name' => 'مدیر قیمت', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'بخش تست', 'icon' => 'fas fa-box']);
        $subsection = AdminSubsection::create([
            'name' => 'طرح‌های قیمت',
            'link' => '/admin/catalog/pricing-plans',
            'icon' => 'fas fa-cubes',
            'section_id' => $section->id,
        ]);
        $subsection->roles()->attach($role->id);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_default_calculation_matches_reference_totals(): void
    {
        ['plan' => $plan, 'required' => $required] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan);

        $this->assertSame('340000000.00', $result['subtotal']);
        $this->assertSame('0.00', $result['promotion_discount']);
        $this->assertFalse($result['promotion_applied']);
        $this->assertSame('0.00', $result['concurrent_discount']);
        $this->assertSame('34000000.00', $result['tax_amount']);
        $this->assertSame('374000000.00', $result['total']);
        $this->assertSame([$required->id], $result['module_ids']);
        $this->assertSame('ریال', $result['currency']);
        $this->assertSame('10.0000', $result['tax_rate']['rate']);
    }

    public function test_per_module_discount_percent_reduces_selected_module_price(): void
    {
        ['plan' => $plan, 'required' => $required, 'sales' => $sales] = $this->makePlan();

        $required->update(['discount_percent' => 10]); // 340M -> 306M
        $sales->update(['discount_percent' => 20]); // 700M -> 560M

        $result = app(ModulePricingService::class)->calculate($plan, [$sales->id]);

        $moduleItems = collect($result['items'])->where('type', 'module')->keyBy('id');
        $this->assertSame('306000000.00', $moduleItems[$required->id]['unit_price']);
        $this->assertSame('340000000.00', $moduleItems[$required->id]['list_price']);
        $this->assertSame('10', $moduleItems[$required->id]['discount_percent']);
        $this->assertSame('560000000.00', $moduleItems[$sales->id]['unit_price']);
        $this->assertSame('700000000.00', $moduleItems[$sales->id]['list_price']);

        // 306M + 560M = 866M, tax 10% = 86.6M, total 952.6M
        $this->assertSame('866000000.00', $result['subtotal']);
        $this->assertSame('86600000.00', $result['tax_amount']);
        $this->assertSame('952600000.00', $result['total']);
    }

    public function test_per_option_discount_percent_reduces_option_unit_price(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'userOption' => $userOption, 'companyOption' => $companyOption] = $this->makePlan();

        $userOption->update(['discount_percent' => 25]); // 200M -> 150M
        $companyOption->update(['discount_percent' => 10]); // system sum 1040M -> 936M per company

        $result = app(ModulePricingService::class)->calculate($plan, [$sales->id], [
            $userOption->id => 2,
            $companyOption->id => 1,
        ]);

        $optionItems = collect($result['items'])->where('type', 'option')->keyBy('id');
        $this->assertSame('150000000.00', $optionItems[$userOption->id]['unit_price']);
        $this->assertSame('200000000.00', $optionItems[$userOption->id]['list_price']);
        $this->assertSame('25', $optionItems[$userOption->id]['discount_percent']);
        $this->assertSame('300000000.00', $optionItems[$userOption->id]['line_total']);

        $this->assertSame('936000000.00', $optionItems[$companyOption->id]['unit_price']);
        $this->assertSame('1040000000.00', $optionItems[$companyOption->id]['list_price']);
        $this->assertSame('10', $optionItems[$companyOption->id]['discount_percent']);
        $this->assertSame('25', $result['option_details'][$userOption->id]['discount_percent']);
    }

    public function test_admin_can_update_module_discount_from_pricing_plans(): void
    {
        ['plan' => $plan, 'sales' => $sales] = $this->makePlan();
        $admin = $this->makeAdminUser();

        Livewire::actingAs($admin)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('updateModuleDiscount', $sales->id, 15)
            ->assertHasNoErrors();

        $this->assertSame(15, (int) $sales->fresh()->discount_percent);
        $this->assertSame('595000000.00', $sales->fresh()->effectiveUnitPrice());
    }

    public function test_admin_can_update_option_discount_from_pricing_plans(): void
    {
        ['plan' => $plan, 'userOption' => $userOption] = $this->makePlan();
        $admin = $this->makeAdminUser();

        Livewire::actingAs($admin)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('updateOptionDiscount', $userOption->id, 30)
            ->assertHasNoErrors();

        $this->assertSame(30, (int) $userOption->fresh()->discount_percent);
        $this->assertSame('140000000.00', $userOption->fresh()->effectiveUnitPrice());
    }

    public function test_admin_rejects_non_integer_discount_percent(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'userOption' => $userOption] = $this->makePlan();
        $admin = $this->makeAdminUser();

        Livewire::actingAs($admin)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('updateModuleDiscount', $sales->id, '12.5')
            ->assertHasNoErrors();

        $this->assertSame(0, (int) $sales->fresh()->discount_percent);

        Livewire::actingAs($admin)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('updateOptionDiscount', $userOption->id, '7.5')
            ->assertHasNoErrors();

        $this->assertSame(0, (int) $userOption->fresh()->discount_percent);
    }

    public function test_promotion_is_opt_in_and_respects_exclusions(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'cold' => $cold] = $this->makePlan();

        $service = app(ModulePricingService::class);

        $withoutPromo = $service->calculate($plan, [$sales->id]);
        $this->assertSame('1040000000.00', $withoutPromo['subtotal']);
        $this->assertSame('0.00', $withoutPromo['promotion_discount']);
        $this->assertSame('1144000000.00', $withoutPromo['total']);

        $plan->update(['promo_is_active' => true]);

        $withPromo = $service->calculate($plan, [$sales->id]);
        $this->assertSame('208000000.00', $withPromo['promotion_discount']);
        $this->assertSame('832000000.00', bcsub($withPromo['subtotal'], $withPromo['promotion_discount'], 2));
        $this->assertSame('83200000.00', $withPromo['tax_amount']);
        $this->assertSame('915200000.00', $withPromo['total']);

        // The cold distribution system is excluded from the promo base.
        $excluded = $service->calculate($plan, [$cold->id]);
        $this->assertSame('1640000000.00', $excluded['subtotal']);
        $this->assertSame('68000000.00', $excluded['promotion_discount']);
        $this->assertSame('157200000.00', $excluded['tax_amount']);
        $this->assertSame('1729200000.00', $excluded['total']);
    }

    public function test_concurrent_discount_requires_all_trigger_modules(): void
    {
        ['plan' => $plan, 'cold' => $cold, 'hot' => $hot] = $this->makePlan();

        $service = app(ModulePricingService::class);

        $single = $service->calculate($plan, [$cold->id]);
        $this->assertFalse($single['concurrent_applied']);
        $this->assertSame('0.00', $single['concurrent_discount']);

        $both = $service->calculate($plan, [$cold->id, $hot->id]);
        $this->assertTrue($both['concurrent_applied']);
        $this->assertSame('2940000000.00', $both['subtotal']);
        $this->assertSame('260000000.00', $both['concurrent_discount']);
        $this->assertSame('268000000.00', $both['tax_amount']);
        $this->assertSame('2948000000.00', $both['total']);
    }

    public function test_promotion_is_applied_before_the_concurrent_discount(): void
    {
        ['plan' => $plan, 'cold' => $cold, 'hot' => $hot] = $this->makePlan();

        $plan->update(['promo_is_active' => true]);

        $result = app(ModulePricingService::class)->calculate($plan, [$cold->id, $hot->id]);

        // Promo base: accounting 340M + hot 1,300M, cold is excluded.
        $this->assertSame('328000000.00', $result['promotion_discount']);
        $this->assertSame('260000000.00', $result['concurrent_discount']);
        $this->assertSame('235200000.00', $result['tax_amount']);
        $this->assertSame('2587200000.00', $result['total']);
    }

    public function test_company_option_is_quantity_times_selected_main_systems(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'advanced' => $advanced, 'companyOption' => $companyOption] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate(
            $plan,
            [$sales->id],
            [$companyOption->id => 2]
        );

        $this->assertSame('1040000000.00', $result['system_sum']);
        $this->assertSame('1040000000.00', $result['option_details'][$companyOption->id]['unit_price']);
        $this->assertSame('2080000000.00', $result['option_details'][$companyOption->id]['line_total']);
        $this->assertSame('3120000000.00', $result['subtotal']);
        $this->assertSame('3432000000.00', $result['total']);

        // Subsystems are not part of the "selected main systems" sum.
        $withSubsystem = app(ModulePricingService::class)->calculate(
            $plan,
            [$sales->id, $advanced->id],
            [$companyOption->id => 1]
        );

        $this->assertSame('1040000000.00', $withSubsystem['system_sum']);
        $this->assertSame('1040000000.00', $withSubsystem['option_details'][$companyOption->id]['line_total']);
        $this->assertSame('2480000000.00', $withSubsystem['subtotal']);
    }

    public function test_service_rejects_missing_prerequisites(): void
    {
        ['plan' => $plan, 'sales' => $sales, 'advanced' => $advanced] = $this->makePlan();

        try {
            app(ModulePricingService::class)->calculate($plan, [$advanced->id]);
            $this->fail('Expected a ValidationException for the missing prerequisite.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('module_selection', $exception->errors());
        }

        $result = app(ModulePricingService::class)->calculate($plan, [$sales->id, $advanced->id]);
        $this->assertContains($advanced->id, $result['module_ids']);
    }

    public function test_or_prerequisite_groups_accept_any_member_of_a_group(): void
    {
        ['plan' => $plan, 'orA' => $orA, 'orB' => $orB, 'orGated' => $orGated] = $this->makePlan();

        $service = app(ModulePricingService::class);

        $withA = $service->calculate($plan, [$orA->id, $orGated->id]);
        $this->assertContains($orGated->id, $withA['module_ids']);

        $withB = $service->calculate($plan, [$orB->id, $orGated->id]);
        $this->assertContains($orGated->id, $withB['module_ids']);

        $this->expectException(ValidationException::class);
        $service->calculate($plan, [$orGated->id]);
    }

    public function test_mobile_option_is_gated_by_its_required_module(): void
    {
        ['plan' => $plan, 'mobile' => $mobile, 'mobileOption' => $mobileOption] = $this->makePlan();

        $service = app(ModulePricingService::class);

        $locked = $service->calculate($plan, [], [$mobileOption->id => 5]);
        $this->assertFalse($locked['option_details'][$mobileOption->id]['available']);
        $this->assertSame(0, $locked['option_details'][$mobileOption->id]['quantity']);
        $this->assertSame('0.00', $locked['option_details'][$mobileOption->id]['line_total']);

        $unlocked = $service->calculate($plan, [$mobile->id], [$mobileOption->id => 5]);
        $this->assertTrue($unlocked['option_details'][$mobileOption->id]['available']);
        $this->assertSame('500000000.00', $unlocked['option_details'][$mobileOption->id]['line_total']);
        $this->assertSame('1240000000.00', $unlocked['subtotal']);
        $this->assertSame('1364000000.00', $unlocked['total']);
    }

    public function test_option_quantity_is_clamped_to_the_admin_maximum(): void
    {
        ['plan' => $plan, 'userOption' => $userOption] = $this->makePlan();

        $result = app(ModulePricingService::class)->calculate($plan, [], [$userOption->id => 50]);

        $this->assertSame(10, $result['option_details'][$userOption->id]['quantity']);
        $this->assertSame('2000000000.00', $result['option_details'][$userOption->id]['line_total']);
        $this->assertSame('2340000000.00', $result['subtotal']);
    }

    public function test_discount_code_remains_supported_for_backward_compatibility(): void
    {
        ['plan' => $plan] = $this->makePlan();

        Discount::create([
            'code' => 'OFF10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $result = app(ModulePricingService::class)->calculate($plan, [], [], 'OFF10');

        $this->assertSame('34000000.00', $result['discount_amount']);
        $this->assertSame('336600000.00', $result['total']);
    }

    public function test_public_module_pricing_page_renders_without_a_consultation_form(): void
    {
        ['product' => $product, 'plan' => $plan] = $this->makePlan();

        $this->get(route('products.price', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee($plan->name)
            ->assertSee('سیستم حسابداری')
            ->assertSee('درخواست مشاوره خرید')
            ->assertDontSee('کد تخفیف')
            ->assertDontSee('نام و نام خانوادگی');
    }

    public function test_public_component_recalculates_every_selection(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'sales' => $sales,
            'userOption' => $userOption,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->assertSet('calculation.total', '374000000.00')
            ->assertSee('374,000,000')
            ->call('toggleModule', $sales->id)
            ->assertSet('calculation.subtotal', '1040000000.00')
            ->assertSet('calculation.total', '1144000000.00')
            ->call('setOptionQuantity', $userOption->id, 2)
            ->assertSet('calculation.subtotal', '1440000000.00')
            ->assertSet('calculation.total', '1584000000.00')
            ->assertSet('optionQuantities.'.$userOption->id, 2)
            ->assertSee('1,584,000,000');
    }

    public function test_public_component_applies_a_package_and_clears_it_on_manual_change(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'required' => $required,
            'sales' => $sales,
            'package' => $package,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->call('applyPackage', $package->id)
            ->assertSet('packageId', $package->id)
            ->assertSet('selectedModules.'.$required->id, true)
            ->assertSet('selectedModules.'.$sales->id, true)
            ->assertSet('calculation.total', '1144000000.00')
            ->call('toggleModule', $sales->id)
            ->assertSet('packageId', null)
            ->assertSet('calculation.total', '374000000.00');
    }

    public function test_public_component_blocks_and_cascades_prerequisites(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'sales' => $sales,
            'advanced' => $advanced,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->call('toggleModule', $advanced->id)
            ->assertSet('selectedModules.'.$advanced->id, null)
            ->assertNotSet('prerequisiteMessage', null)
            ->call('toggleModule', $sales->id)
            ->call('toggleModule', $advanced->id)
            ->assertSet('selectedModules.'.$advanced->id, true)
            ->call('toggleModule', $sales->id)
            ->assertSet('selectedModules.'.$advanced->id, null)
            ->assertSet('calculation.subtotal', '340000000.00');
    }

    public function test_public_component_opens_the_prerequisite_modal_and_closes_it(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'sales' => $sales,
            'advanced' => $advanced,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->assertSet('showPrerequisiteModal', false)
            ->call('toggleModule', $advanced->id)
            ->assertSet('selectedModules.'.$advanced->id, null)
            ->assertSet('showPrerequisiteModal', true)
            ->assertSet('prerequisiteMissing', ['سیستم مشتریان و فروش'])
            ->assertSee('پیش‌نیازهای این آیتم')
            ->call('closePrerequisiteModal')
            ->assertSet('showPrerequisiteModal', false)
            ->assertSet('prerequisiteMissing', [])
            ->assertSet('prerequisiteMessage', null)
            ->assertDontSee('پیش‌نیازهای این آیتم')
            ->call('toggleModule', $sales->id)
            ->call('toggleModule', $advanced->id)
            ->assertSet('selectedModules.'.$advanced->id, true)
            ->assertSet('showPrerequisiteModal', false);
    }

    public function test_public_component_gates_the_mobile_option_until_its_module_is_selected(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'mobile' => $mobile,
            'mobileOption' => $mobileOption,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->call('setOptionQuantity', $mobileOption->id, 5)
            ->assertSet('optionQuantities.'.$mobileOption->id, 0)
            ->call('toggleModule', $mobile->id)
            ->call('setOptionQuantity', $mobileOption->id, 5)
            ->assertSet('optionQuantities.'.$mobileOption->id, 5)
            ->assertSet('calculation.subtotal', '1240000000.00')
            ->assertSet('calculation.total', '1364000000.00');
    }

    public function test_public_component_clamps_option_quantities(): void
    {
        [
            'product' => $product,
            'plan' => $plan,
            'userOption' => $userOption,
        ] = $this->makePlan();

        Livewire::test(ModulePricing::class, ['productId' => $product->id, 'planId' => $plan->id])
            ->call('setOptionQuantity', $userOption->id, 50)
            ->assertSet('optionQuantities.'.$userOption->id, 10)
            ->call('decrementOption', $userOption->id)
            ->assertSet('optionQuantities.'.$userOption->id, 9)
            ->call('incrementOption', $userOption->id)
            ->assertSet('optionQuantities.'.$userOption->id, 10);
    }

    public function test_service_sales_disables_production_and_trade_inventory(): void
    {
        ['product' => $product, 'plan' => $plan] = $this->makePlan();

        $service = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'سیستم فروش خدماتی',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 670000000,
            'is_active' => true,
        ]);
        $production = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'سیستم تامین کنندگان و انبار تولیدی',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 700000000,
            'disabled_by_module_ids' => [$service->id],
            'is_active' => true,
        ]);
        $trade = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'سیستم تامین کنندگان و انبار بازرگانی',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 650000000,
            'disabled_by_module_ids' => [$service->id],
            'is_active' => true,
        ]);

        $serviceResult = app(ModulePricingService::class)->calculate($plan, [$service->id]);
        $this->assertSame(['سیستم فروش خدماتی'], $serviceResult['disabled_modules'][$production->id]);
        $this->assertSame(['سیستم فروش خدماتی'], $serviceResult['disabled_modules'][$trade->id]);
        $this->assertArrayNotHasKey($service->id, $serviceResult['disabled_modules']);

        $combined = app(ModulePricingService::class)->calculate($plan, [$service->id, $trade->id]);
        $this->assertSame(['سیستم فروش خدماتی'], $combined['disabled_modules'][$trade->id]);
        $this->assertSame(['سیستم فروش خدماتی'], $combined['disabled_modules'][$production->id]);
        $this->assertSame('1660000000.00', $combined['subtotal']);
        $this->assertSame('1826000000.00', $combined['total']);

        // Selecting the service after the inventory keeps the previous
        // selection (like the reference) but locks further changes.
        $component = Livewire::test(ModulePricing::class, [
            'productId' => $product->id,
            'planId' => $plan->id,
        ])
            ->call('toggleModule', $trade->id)
            ->assertSet('selectedModules.'.$trade->id, true)
            ->call('toggleModule', $service->id)
            ->assertSet('selectedModules.'.$trade->id, true)
            ->assertSet('showPrerequisiteModal', false)
            ->call('toggleModule', $trade->id)
            ->assertSet('selectedModules.'.$trade->id, true)
            ->assertSet('showPrerequisiteModal', true)
            ->assertSet('prerequisiteModalTitle', 'این آیتم غیرفعال شده است')
            ->assertSet('prerequisiteMissing', ['سیستم فروش خدماتی']);

        $this->assertStringContainsString('غیرفعال شده است', $component->get('prerequisiteMessage'));

        // Starting from the other direction blocks adding the inventory.
        $fresh = Livewire::test(ModulePricing::class, [
            'productId' => $product->id,
            'planId' => $plan->id,
        ])
            ->call('toggleModule', $service->id)
            ->call('toggleModule', $production->id)
            ->assertSet('showPrerequisiteModal', true);

        $this->assertArrayNotHasKey($production->id, $fresh->get('selectedModules'));
    }

    public function test_admin_can_mark_a_module_as_disabled_by_other_modules(): void
    {
        $user = $this->makeAdminUser();
        ['plan' => $plan, 'sales' => $sales] = $this->makePlan();

        $trade = PricingModule::create([
            'pricing_plan_id' => $plan->id,
            'name' => 'سیستم تامین کنندگان و انبار بازرگانی',
            'category' => PricingPlan::CATEGORY_SYSTEM,
            'price' => 650000000,
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('openModuleForm', $trade->id)
            ->set('moduleDisabledByModuleIds', [$sales->id])
            ->call('saveModule')
            ->assertHasNoErrors();

        $this->assertSame([$sales->id], $trade->fresh()->disabledByModuleIds());
    }

    public function test_admin_can_create_a_plan_with_promo_and_concurrent_triggers(): void
    {
        $user = $this->makeAdminUser();

        $this->actingAs($user)->get(route('catalog.pricing-plans'))->assertOk();

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('openPlanForm')
            ->set('name', 'طرح تست سپیدار')
            ->set('slug', 'sepidar-admin-test')
            ->set('currency', 'ریال')
            ->set('basePrice', 0)
            ->set('discountPercent', 20)
            ->set('promoIsActive', true)
            ->set('promoLabel', '۲۰٪ تخفیف پروموشن')
            ->set('concurrentDiscountAmount', 260000000)
            ->set('concurrentDiscountLabel', 'تخفیف خرید همزمان')
            ->set('isActive', true)
            ->call('savePlan')
            ->assertHasNoErrors();

        $plan = PricingPlan::where('slug', 'sepidar-admin-test')->firstOrFail();

        $this->assertSame('ریال', $plan->currency);
        $this->assertTrue($plan->promo_is_active);
        $this->assertSame('20.00', $plan->discount_percent);
        $this->assertSame('260000000.00', $plan->concurrent_discount_amount);

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('openModuleForm')
            ->set('moduleName', 'سیستم حسابداری')
            ->set('moduleCode', '18_1')
            ->set('moduleCategory', PricingPlan::CATEGORY_SYSTEM)
            ->set('modulePrice', 340000000)
            ->set('moduleIsRequired', true)
            ->call('saveModule')
            ->assertHasNoErrors()
            ->call('openModuleForm')
            ->set('moduleName', 'سیستم پخش سرد')
            ->set('moduleCode', '18_13')
            ->set('moduleCategory', PricingPlan::CATEGORY_SYSTEM)
            ->set('modulePrice', 1300000000)
            ->set('moduleIsPromoExcluded', true)
            ->call('saveModule')
            ->assertHasNoErrors();

        $cold = PricingModule::where('pricing_plan_id', $plan->id)->where('code', '18_13')->firstOrFail();

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('openPlanForm', $plan->id)
            ->set('concurrentTriggerModuleIds', [$cold->id])
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertSame([$cold->id], $plan->fresh()->concurrentTriggerIds());

        $this->assertDatabaseHas('pricing_modules', [
            'pricing_plan_id' => $plan->id,
            'code' => '18_1',
            'is_required' => true,
        ]);
        $this->assertDatabaseHas('pricing_modules', [
            'pricing_plan_id' => $plan->id,
            'code' => '18_13',
            'is_promo_excluded' => true,
        ]);
    }

    public function test_admin_can_manage_module_prerequisite_groups(): void
    {
        $user = $this->makeAdminUser();
        ['plan' => $plan, 'sales' => $sales, 'required' => $required] = $this->makePlan();

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('openModuleForm')
            ->set('moduleName', 'گزارش پیشرفته')
            ->set('moduleCategory', PricingPlan::CATEGORY_SUBSYSTEM)
            ->set('modulePrice', 100000000)
            ->set('modulePrerequisiteGroups', [[$required->id], [$sales->id]])
            ->call('saveModule')
            ->assertHasNoErrors();

        $module = PricingModule::where('pricing_plan_id', $plan->id)->where('name', 'گزارش پیشرفته')->firstOrFail();

        $this->assertSame([[$required->id], [$sales->id]], $module->prerequisiteGroups());
    }

    public function test_admin_can_manage_options_and_packages(): void
    {
        $user = $this->makeAdminUser();
        ['plan' => $plan, 'required' => $required, 'sales' => $sales] = $this->makePlan();

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('openOptionForm')
            ->set('optionName', 'چند شرکت همزمان')
            ->set('optionType', PricingOption::TYPE_SYSTEM_SUM_MULTIPLIER)
            ->set('optionUnitLabel', 'شرکت')
            ->set('optionUnitPrice', 0)
            ->set('optionMinQuantity', 0)
            ->set('optionMaxQuantity', 8)
            ->set('optionDefaultQuantity', 0)
            ->call('saveOption')
            ->assertHasNoErrors()
            ->call('openPackageForm')
            ->set('packageName', 'بسته آزمایشی')
            ->set('packageModuleIds', [$required->id, $sales->id])
            ->call('savePackage')
            ->assertHasNoErrors();

        $option = PricingOption::where('pricing_plan_id', $plan->id)
            ->where('name', 'چند شرکت همزمان')
            ->firstOrFail();
        $this->assertSame(PricingOption::TYPE_SYSTEM_SUM_MULTIPLIER, $option->type);

        $package = PricingPackage::where('pricing_plan_id', $plan->id)
            ->where('name', 'بسته آزمایشی')
            ->firstOrFail();
        $this->assertCount(2, $package->modules);
        $this->assertDatabaseHas('pricing_package_module', [
            'pricing_package_id' => $package->id,
            'pricing_module_id' => $sales->id,
        ]);

        Livewire::actingAs($user)
            ->test(PricingPlanManager::class)
            ->call('manageModules', $plan->id)
            ->call('deletePackage', $package->id)
            ->call('deleteOption', $option->id);

        $this->assertDatabaseMissing('pricing_packages', ['id' => $package->id]);
        $this->assertDatabaseMissing('pricing_options', ['id' => $option->id]);
    }

    public function test_seeded_reference_data_produces_the_documented_package_totals(): void
    {
        Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'سیستم حسابداری سازمانی سپیدار (نمونه)',
            'slug' => 'sepidar-erp-system-demo',
            'short_description' => 'نمایشی',
            'base_price' => 0,
            'is_active' => true,
        ]);

        $this->seed(PricingPlanDemoSeeder::class);

        $plan = PricingPlan::where('slug', 'sepidar-price-calculator')->firstOrFail();

        $this->assertSame('ریال', $plan->currency);
        $this->assertFalse($plan->promo_is_active);
        $this->assertSame('20.00', $plan->discount_percent);
        $this->assertCount(30, $plan->modules);
        $this->assertCount(4, $plan->options);
        $this->assertCount(5, $plan->packages);
        $this->assertCount(2, $plan->concurrentTriggerIds());
        $this->assertSame(10.0, (float) $plan->taxRate->rate);

        $service = app(ModulePricingService::class);

        $default = $service->calculate($plan);
        $this->assertSame('340000000.00', $default['subtotal']);
        $this->assertSame('374000000.00', $default['total']);

        $expectedPackageTotals = [
            'نرم افزار حسابداری بازرگانی' => '3179000000.00',
            'نرم افزار حسابداری تولیدی' => '4004000000.00',
            'نرم افزار حسابداری خدماتی' => '2431000000.00',
            'نرم افزار حسابداری پیمانکاری' => '2574000000.00',
            'نرم افزار پخش مویرگی' => '5049000000.00',
        ];

        foreach ($expectedPackageTotals as $packageName => $expectedTotal) {
            $package = $plan->packages()->where('name', $packageName)->with('modules')->firstOrFail();
            $result = $service->calculate($plan, $package->modules->pluck('id')->all());

            $this->assertSame($expectedTotal, $result['total'], $packageName);
        }

        $mobileOption = $plan->options()->where('name', 'تعداد کاربر اضافه موبایل و تبلت سفارش گیری')->firstOrFail();
        $this->assertNotNull($mobileOption->required_module_id);
        $this->assertSame(20, $mobileOption->max_quantity);
    }
}
