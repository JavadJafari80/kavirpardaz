<?php

namespace Tests\Feature\Catalog;

use Packages\Pricing\Http\Livewire\Public\CloudPricing;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Pricing\Services\BundleQuestionService;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Pricing\Database\Seeders\PricingSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integration tests over the seeded Sepidar Cloud data. All prices come from
 * the official cloud pricing page (Toman, monthly): the three ready plans sum
 * to 6.6M / 9.4M / 9.9M per month and the 12-month period bills 10 months
 * (2 months free).
 */
class CloudCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private ModulePricingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PricingSystemSeeder::class);
        $this->service = app(ModulePricingService::class);
    }

    private function plan(string $slug): PricingPlan
    {
        return PricingPlan::where('slug', $slug)->firstOrFail();
    }

    public function test_ready_plan_monthly_rates_match_official_prices(): void
    {
        $expected = [
            'cloud-khadamati' => '6600000',
            'cloud-bazargani' => '9400000',
            'cloud-tolidi' => '9900000',
        ];

        foreach ($expected as $slug => $monthly) {
            $plan = $this->plan($slug);
            $six = $plan->periodByMonths(6);
            $result = $this->service->calculate($plan, [], [], null, null, false, null, $six);

            $this->assertSame($monthly.'.00', $result['effective_monthly'], $slug);
            $this->assertSame(((int) $monthly * 6).'.00', $result['total'], $slug);
        }
    }

    public function test_twelve_month_period_charges_ten_months(): void
    {
        $plan = $this->plan('cloud-khadamati');
        $period = $plan->periodByMonths(12);

        $result = $this->service->calculate($plan, [], [], null, null, false, null, $period);

        // 6.6M × 10 billed months = 66,000,000; effective monthly = 5.5M.
        $this->assertSame('66000000.00', $result['total']);
        $this->assertSame('5500000.00', $result['effective_monthly']);
        $this->assertSame(10, $result['period']['billed_months']);
    }

    public function test_ready_plan_systems_match_official_lists(): void
    {
        $expected = [
            'cloud-khadamati' => ['accounting', 'cash', 'service', 'tax'],
            'cloud-bazargani' => ['accounting', 'cash', 'trade', 'goods', 'tax'],
            'cloud-tolidi' => ['accounting', 'cash', 'production', 'goods', 'tax'],
        ];

        foreach ($expected as $slug => $codes) {
            $plan = $this->plan($slug);

            // Locked systems exactly like the official plans.
            $this->assertEqualsCanonicalizing(
                $codes,
                $plan->modules()->where('is_active', true)->where('is_required', true)->pluck('code')->all(),
                $slug
            );

            // Payroll is the only optional addon of the ready plans.
            $this->assertEqualsCanonicalizing(
                ['payroll'],
                $plan->modules()->where('is_active', true)->where('is_required', false)->pluck('code')->all(),
                $slug
            );
        }
    }

    public function test_payroll_addon_can_be_added_to_a_ready_plan(): void
    {
        $plan = $this->plan('cloud-khadamati');
        $payroll = $plan->modules()->where('code', 'payroll')->firstOrFail();
        $period = $plan->periodByMonths(12);

        $result = $this->service->calculate($plan, [$payroll->id], [], null, null, false, null, $period);

        // (6.6M + 2.2M payroll) × 10 = 88,000,000
        $this->assertSame('88000000.00', $result['total']);
        $this->assertSame('7333333.33', $result['effective_monthly']);
    }

    public function test_bundle_answers_resolve_like_the_official_builder(): void
    {
        $product = Product::where('slug', 'sepidar-cloud')->firstOrFail();
        $bundle = $this->plan('cloud-custom-bundle');
        $service = app(BundleQuestionService::class);
        $questions = $service->activeQuestions($product);

        // Service path: accounting, cash, service (+tax).
        $selected = $service->resolveModuleIds($bundle, $questions, ['path' => 'service', 'tax' => 'yes']);
        $codes = $this->codesFor($selected);
        $this->assertEqualsCanonicalizing(['accounting', 'cash', 'service', 'tax'], $codes);

        // Trading path with sales: accounting, warehouse, cash, goods (+tax).
        $selected = $service->resolveModuleIds($bundle, $questions, ['path' => 'trade', 'invoice' => 'sale', 'tax' => 'yes']);
        $this->assertEqualsCanonicalizing(
            ['accounting', 'cash', 'trade', 'goods', 'tax'],
            $this->codesFor($selected)
        );

        // Only finance: accounting alone (no cash).
        $selected = $service->resolveModuleIds($bundle, $questions, ['path' => 'base', 'cashq' => 'no']);
        $this->assertEqualsCanonicalizing(['accounting'], $this->codesFor($selected));

        // Payroll toggles on top of any path.
        $selected = $service->resolveModuleIds($bundle, $questions, ['path' => 'base', 'cashq' => 'no', 'payroll' => 'yes']);
        $this->assertEqualsCanonicalizing(['accounting', 'payroll'], $this->codesFor($selected));
    }

    public function test_bundle_service_selection_matches_the_ready_plan(): void
    {
        $product = Product::where('slug', 'sepidar-cloud')->firstOrFail();
        $bundle = $this->plan('cloud-custom-bundle');
        $service = app(BundleQuestionService::class);
        $questions = $service->activeQuestions($product);

        $selected = $service->resolveModuleIds($bundle, $questions, ['path' => 'service', 'tax' => 'yes']);
        $match = $service->matchingReadyPlan($product, $bundle, $selected);

        $this->assertNotNull($match);
        $this->assertSame('پلن خدماتی', $match->name);
    }

    public function test_bundle_users_pricing_and_periods(): void
    {
        $bundle = $this->plan('cloud-custom-bundle');
        $usersOption = $bundle->options()->where('type', 'per_user')->firstOrFail();
        $period = $bundle->periodByMonths(12);

        // 2 extra users: (1,000,000 accounting) × 10 + 2 × 1,000,000 × 10 = 30,000,000
        $result = $this->service->calculate($bundle, [], [$usersOption->id => 2], null, null, false, null, $period);
        $this->assertSame('30000000.00', $result['total']);
        $this->assertSame('2500000.00', $result['effective_monthly']);

        // Max 4 extra users enforced by the engine.
        $result = $this->service->calculate($bundle, [], [$usersOption->id => 99], null, null, false, null, $period);
        $this->assertSame(4, $result['option_quantities'][$usersOption->id]);
    }

    public function test_cloud_plans_have_no_tax_by_default(): void
    {
        foreach (PricingPlan::where('product_id', Product::where('slug', 'sepidar-cloud')->first()->id)->get() as $plan) {
            $this->assertNull($plan->tax_rate_id);
        }
    }

    public function test_cloud_component_full_flow(): void
    {
        $product = Product::where('slug', 'sepidar-cloud')->firstOrFail();

        $component = Livewire::test(CloudPricing::class, ['productId' => $product->id]);

        // Default period is 12 months and three ready cards are rendered.
        // The bundle starts with only the required base system (accounting):
        // 1,000,000 × 10 billed months = 10,000,000.
        $this->assertSame(12, $component->instance()->periodMonths);
        $this->assertCount(3, $component->instance()->readyCalculations);
        $this->assertSame('10000000.00', $component->instance()->bundleCalculation['total']);

        // Answers: service path + moadian, no payroll, 3 users.
        $component->call('answer', 'path', 'service');
        $component->call('answer', 'tax', 'yes');
        $component->call('answer', 'payroll', 'no');
        $component->call('setBundleUsers', 3);

        $this->assertSame('86000000.00', $component->instance()->bundleCalculation['total']);
        $this->assertSame('ready', $component->instance()->bundleHint['state']);

        // Switching to 6 months: (6.6M + 2 extra users × 1M) × 6 = 51.6M.
        $component->call('setPeriod', 6);
        $this->assertSame('51600000.00', $component->instance()->bundleCalculation['total']);

        // Back to 12 months, then the payroll addon on a ready plan card:
        // (6.6M + 2.2M payroll) × 10 billed months = 88M.
        $component->call('setPeriod', 12);
        $khadamati = $this->plan('cloud-khadamati');
        $component->set('payrollAddons.'.$khadamati->id, true);
        $calculations = collect($component->instance()->readyCalculations)->firstWhere('plan.id', $khadamati->id);
        $this->assertSame('88000000.00', $calculations['calculation']['total']);
    }

    public function test_adding_users_question_answer_updates_selection(): void
    {
        $product = Product::where('slug', 'sepidar-cloud')->firstOrFail();
        $service = app(BundleQuestionService::class);

        $questions = $service->activeQuestions($product);
        $usersQuestion = $questions->firstWhere('input_type', \Packages\Pricing\Models\PricingQuestion::TYPE_USER_COUNT);

        $this->assertNotNull($usersQuestion);
        $this->assertEqualsCanonicalizing(['path', 'invoice', 'tax', 'cashq', 'payroll', 'users'], $questions->pluck('code')->all());
    }

    private function codesFor(array $moduleIds): array
    {
        return \Packages\Pricing\Models\PricingModule::whereIn('id', $moduleIds)->orderBy('code')->pluck('code')->all();
    }
}
