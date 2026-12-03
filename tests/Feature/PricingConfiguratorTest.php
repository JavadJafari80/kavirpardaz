<?php

namespace Tests\Feature;

use Packages\Pricing\Http\Livewire\Public\PricingConfigurator;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PricingConfiguratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_selecting_purchase_type_moves_to_next_step(): void
    {
        Livewire::test(PricingConfigurator::class)
            ->assertSet('step', 1)
            ->call('selectPurchaseType', 'new')
            ->assertSet('purchaseType', 'new')
            ->assertSet('step', 2)
            ->assertHasNoErrors();

        Livewire::test(PricingConfigurator::class)
            ->call('selectPurchaseType', 'existing')
            ->assertSet('purchaseType', 'existing')
            ->assertSet('step', 2);
    }

    public function test_configurator_calculates_selected_product(): void
    {
        $product = Product::create([
            'type' => Product::TYPE_SOFTWARE,
            'name' => 'نرم‌افزار تست',
            'slug' => 'configurator-product',
            'base_price' => 1000000,
            'is_active' => true,
        ]);

        TaxRate::create([
            'name' => 'مالیات تست',
            'rate' => 9,
            'effective_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        Livewire::test(PricingConfigurator::class)
            ->call('toggleProduct', $product->id)
            ->call('updateQuantity', $product->id, 2)
            ->assertSet('productQuantities.'.$product->id, 2)
            ->assertSet('validationErrors', [])
            ->assertSet('calculation.total', '2000000.00');
    }

    public function test_next_step_requires_a_product_selection(): void
    {
        Livewire::test(PricingConfigurator::class)
            ->call('selectPurchaseType', 'new')
            ->call('nextStep')
            ->assertSet('step', 2)
            ->assertSee('حداقل یک محصول انتخاب شود');
    }
}
