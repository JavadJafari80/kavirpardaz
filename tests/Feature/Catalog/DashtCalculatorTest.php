<?php

namespace Tests\Feature\Catalog;

use Packages\Pricing\Http\Livewire\Public\DashtPricing;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Pricing\Services\ModulePricingService;
use Packages\Pricing\Database\Seeders\PricingSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integration tests over the seeded Dasht data. All prices come from the
 * official Dasht pricing page (Rial) and the 10% tax rate configured there.
 */
class DashtCalculatorTest extends TestCase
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

    public function test_general_base_level_offers_the_official_structure(): void
    {
        $plan = $this->plan('dasht-omoomi-payeh');

        // Web service, advanced accounting and Moadian are not purchasable on
        // the base level; SMS and the install service are.
        $codes = $plan->modules->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['sms', 'install-training'], $codes);

        // Extra POS terminals are disabled on the general base level.
        $optionNames = $plan->options->pluck('name')->all();
        $this->assertContains('افزایش تعداد دفتر حساب فروشگاه', $optionNames);
        $this->assertContains('افزایش تعداد نصب روی کامپیوتر داخل شبکه', $optionNames);
        $this->assertNotContains('افزایش تعداد صندوق فروشگاهی', $optionNames);
    }

    public function test_general_base_total_matches_official_prices(): void
    {
        $plan = $this->plan('dasht-omoomi-payeh');
        $result = $this->service->calculate($plan, [], [], null, $plan->tax_rate_id);

        // Base 80,000,000 with 10% tax = 88,000,000 Rial.
        $this->assertSame('80000000.00', $result['subtotal']);
        $this->assertSame('8000000.00', $result['tax_amount']);
        $this->assertSame('88000000.00', $result['total']);
    }

    public function test_advanced_level_prices_match_official_page(): void
    {
        // General advanced: 260,000,000
        $result = $this->service->calculate($this->plan('dasht-omoomi-pishrafte'), [], []);
        $this->assertSame('260000000.00', $result['subtotal']);

        // Specialized advanced levels are 280,000,000 (except computer/household
        // standard 220,000,000 — checked separately below).
        foreach (['dasht-pooshak-kaif-kafsh-pishrafte', 'dasht-supermarket-pishrafte'] as $slug) {
            $result = $this->service->calculate($this->plan($slug), [], []);
            $this->assertSame('280000000.00', $result['subtotal']);
        }

        $result = $this->service->calculate($this->plan('dasht-computer-mobile-standard'), [], []);
        $this->assertSame('220000000.00', $result['subtotal']);
    }

    public function test_sms_subsystem_is_absent_from_specialized_advanced_plans(): void
    {
        $standard = $this->plan('dasht-pooshak-kaif-kafsh-standard');
        $this->assertContains('sms', $standard->modules->pluck('code')->all());

        $advanced = $this->plan('dasht-pooshak-kaif-kafsh-pishrafte');
        $this->assertNotContains('sms', $advanced->modules->pluck('code')->all());

        // The general advanced level keeps the SMS subsystem (official form logic).
        $generalAdvanced = $this->plan('dasht-omoomi-pishrafte');
        $this->assertContains('sms', $generalAdvanced->modules->pluck('code')->all());
    }

    public function test_full_scenario_with_subsystems_and_quantities(): void
    {
        // Clothing standard: 200M + SMS 50M + install 30M
        // + 2 extra POS (2 × 100M) + 1 extra desk (250M) + 3 extra network installs (3 × 6M)
        $plan = $this->plan('dasht-pooshak-kaif-kafsh-standard');
        $modules = $plan->modules->keyBy('code');
        $options = $plan->options->keyBy('name');

        $result = $this->service->calculate(
            $plan,
            [$modules['sms']->id, $modules['install-training']->id],
            [
                $options['افزایش تعداد صندوق فروشگاهی']->id => 2,
                $options['افزایش تعداد دفتر حساب فروشگاه']->id => 1,
                $options['افزایش تعداد نصب روی کامپیوتر داخل شبکه']->id => 3,
            ],
            null,
            $plan->tax_rate_id
        );

        $this->assertSame('748000000.00', $result['subtotal']);
        $this->assertSame('74800000.00', $result['tax_amount']);
        $this->assertSame('822800000.00', $result['total']);
    }

    public function test_extra_network_installs_require_the_install_service(): void
    {
        $plan = $this->plan('dasht-pooshak-kaif-kafsh-standard');
        $options = $plan->options->keyBy('name');
        $installsOption = $options['افزایش تعداد نصب روی کامپیوتر داخل شبکه'];

        $result = $this->service->calculate($plan, [], [$installsOption->id => 2], null, $plan->tax_rate_id);

        // Without the install module the extra installs are zeroed by the engine.
        $this->assertSame('0', (string) $result['option_quantities'][$installsOption->id]);
        $this->assertSame('200000000.00', $result['subtotal']);
    }

    public function test_component_switches_versions_and_levels(): void
    {
        $product = Product::where('slug', 'dasht-omoomi')->first();

        $component = Livewire::test(DashtPricing::class, ['productId' => $product->id]);
        $this->assertSame('88000000.00', $component->instance()->calculation['total']);

        // Switch to the clothing version → its first level becomes active.
        $clothing = Product::where('slug', 'dasht-pooshak-kaif-kafsh')->first();
        $component->call('switchVersion', $clothing->id);

        $this->assertSame($clothing->id, $component->instance()->productId);
        $this->assertSame('200000000.00', $component->instance()->calculation['subtotal']);

        // Switch to the advanced level → 280M.
        $advanced = PricingPlan::where('slug', 'dasht-pooshak-kaif-kafsh-pishrafte')->first();
        $component->call('switchPlan', $advanced->id);
        $this->assertSame('280000000.00', $component->instance()->calculation['subtotal']);
    }

    public function test_toggle_module_and_option_quantities_through_component(): void
    {
        $product = Product::where('slug', 'dasht-pooshak-kaif-kafsh')->first();
        $component = Livewire::test(DashtPricing::class, ['productId' => $product->id]);

        $plan = PricingPlan::where('slug', 'dasht-pooshak-kaif-kafsh-standard')->firstOrFail();
        $component->call('switchPlan', $plan->id);

        $sms = $plan->modules()->where('code', 'sms')->first();
        $component->call('toggleModule', $sms->id);

        $this->assertSame('250000000.00', $component->instance()->calculation['subtotal']);

        $desk = $plan->options()->where('name', 'افزایش تعداد دفتر حساب فروشگاه')->first();
        $component->call('incrementOption', $desk->id);
        $this->assertSame('500000000.00', $component->instance()->calculation['subtotal']);
    }

    public function test_all_ten_versions_have_plans(): void
    {
        $versions = Product::where('calculator_type', Product::CALCULATOR_DASHT)->get();

        $this->assertCount(10, $versions);

        foreach ($versions as $version) {
            $this->assertGreaterThan(0, $version->pricingPlans()->count(), $version->slug);
        }
    }
}
