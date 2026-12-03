<?php

namespace Tests\Feature\Catalog;

use Packages\Catalog\Models\Discount;
use Packages\Catalog\Models\PriceList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPrice;
use Packages\Sales\Models\Quote;
use Packages\Catalog\Models\TaxRate;
use App\Models\User;
use Packages\Pricing\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PricingEngineTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    private function baseProducts(): array
    {
        $create = fn (array $data) => Product::create(array_merge([
            'name' => 'Pro',
            'slug' => 'pro-'.str()->random(6),
            'type' => Product::TYPE_MAIN,
            'base_price' => 1000000,
            'is_active' => true,
        ], $data));

        return [
            'main' => $create(['name' => 'محصول اصلی', 'slug' => 'main-product', 'base_price' => 1000000]),
            'feature' => $create(['name' => 'ویژگی اختياري', 'slug' => 'optional-feature', 'type' => Product::TYPE_OPTIONAL_FEATURE, 'base_price' => 250000]),
            'sub' => $create(['name' => 'زيرسيستم', 'slug' => 'sub-product', 'type' => Product::TYPE_SUBSYSTEM, 'base_price' => 500000]),
        ];
    }

    public function test_resolve_product_price_falls_back_to_base_price(): void
    {
        $products = $this->baseProducts();
        $price = app(PricingService::class)->resolveProductPrice($products['main']->id);

        $this->assertSame('1000000.00', $price['amount']);
        $this->assertSame('base_price', $price['source']);
    }

    public function test_resolve_product_price_uses_effective_price_list_price(): void
    {
        $products = $this->baseProducts();
        $list = PriceList::create([
            'name' => 'لیست تست',
            'slug' => 'test-list',
            'is_default' => true,
            'is_active' => true,
        ]);

        ProductPrice::create([
            'price_list_id' => $list->id,
            'product_id' => $products['main']->id,
            'amount' => 900000,
            'effective_from' => today(),
        ]);

        $price = app(PricingService::class)->resolveProductPrice($products['main']->id, 'test-list');

        $this->assertSame('900000.00', $price['amount']);
        $this->assertSame('price_list', $price['source']);
    }

    public function test_calculate_subtotal_and_quantity(): void
    {
        $products = $this->baseProducts();

        $result = app(PricingService::class)->calculate([
            'items' => [
                ['product_id' => $products['main']->id, 'quantity' => 2],
                ['product_id' => $products['feature']->id, 'quantity' => 1],
            ],
        ]);

        $this->assertSame('2250000.00', $result['subtotal']);
        $this->assertSame('0.00', $result['discount_amount']);
        $this->assertSame('2250000.00', $result['total']);
    }

    public function test_percentage_discount_is_calculated(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $result = app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'SAVE10',
        ]);

        $this->assertSame('1000000.00', $result['subtotal']);
        $this->assertSame('100000.00', $result['discount_amount']);
        $this->assertSame('900000.00', $result['total']);
    }

    public function test_discount_is_capped_by_max_discount_amount(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'CAP50',
            'type' => 'percentage',
            'value' => 50,
            'min_order_amount' => 0,
            'max_discount_amount' => 120000,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $result = app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 10]],
            'discount_code' => 'CAP50',
        ]);

        $this->assertSame('120000.00', $result['discount_amount']);
    }

    public function test_fixed_discount_cannot_exceed_subtotal(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'FIX2000',
            'type' => 'fixed',
            'value' => 2000000,
            'min_order_amount' => 0,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $result = app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'FIX2000',
        ]);

        $this->assertSame('1000000.00', $result['discount_amount']);
        $this->assertSame('0.00', $result['total']);
    }

    public function test_discount_below_min_order_amount_is_rejected(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'BIG50',
            'type' => 'percentage',
            'value' => 50,
            'min_order_amount' => 5000000,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'BIG50',
        ]);
    }

    public function test_expired_or_inactive_discount_is_rejected(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'EXPIRED',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'effective_from' => today()->subDays(10),
            'effective_to' => today()->subDays(1),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'EXPIRED',
        ]);
    }

    public function test_discount_usage_limit_is_enforced(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'ONCE',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'usage_limit' => 1,
            'used_count' => 1,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'ONCE',
        ]);
    }

    public function test_authorized_discount_requires_authorizer(): void
    {
        $products = $this->baseProducts();
        Discount::create([
            'code' => 'MANUAL',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'requires_authorization' => true,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'MANUAL',
        ], []);
    }

    public function test_authorized_discount_passes_with_authorizer(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();
        Discount::create([
            'code' => 'MANUAL',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'requires_authorization' => true,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $result = app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'MANUAL',
        ], ['authorized_by' => $user->id]);

        $this->assertSame('900000.00', $result['total']);
    }

    public function test_tax_is_applied_on_discounted_amount(): void
    {
        $products = $this->baseProducts();
        TaxRate::create([
            'name' => 'مالیات ۹%',
            'rate' => 9,
            'is_active' => true,
            'effective_from' => today(),
        ]);

        $result = app(PricingService::class)->calculate([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'tax_rate_id' => 1,
        ]);

        $this->assertSame('90000.00', $result['tax_amount']);
        $this->assertSame('1090000.00', $result['total']);
    }

    public function test_inactive_product_cannot_be_priced(): void
    {
        $inactive = Product::create([
            'name' => 'غیرفعال',
            'slug' => 'inactive-pricing',
            'type' => Product::TYPE_MAIN,
            'base_price' => 1000000,
            'is_active' => false,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->calculate([
            'items' => [['product_id' => $inactive->id, 'quantity' => 1]],
        ]);
    }

    public function test_quote_creation_stores_immutable_snapshot(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();

        $quote = app(PricingService::class)->createQuote([
            'items' => [
                ['product_id' => $products['main']->id, 'quantity' => 2],
                ['product_id' => $products['feature']->id, 'quantity' => 1],
            ],
        ], $user);

        $this->assertSame('2250000.00', $quote->total_amount);
        $this->assertDatabaseHas('quotes', ['id' => $quote->id, 'total_amount' => '2250000.00']);
        $this->assertDatabaseHas('quote_items', [
            'quote_id' => $quote->id,
            'product_id' => $products['main']->id,
            'quantity' => 2,
            'unit_price' => '1000000.00',
            'line_total' => '2000000.00',
        ]);
        $this->assertDatabaseHas('quote_items', [
            'quote_id' => $quote->id,
            'product_id' => $products['feature']->id,
            'unit_price' => '250000.00',
            'line_total' => '250000.00',
        ]);

        // Price change afterward must NOT alter the quoted snapshot.
        $products['main']->update(['base_price' => 999999999]);
        ProductPrice::create([
            'price_list_id' => null,
            'product_id' => $products['main']->id,
            'amount' => 50000,
            'effective_from' => today(),
        ]);

        $fresh = Quote::find($quote->id);
        $this->assertSame('2250000.00', $fresh->total_amount);
        $this->assertSame('2000000.00', $fresh->items->first()->line_total);
    }

    public function test_quote_requires_authorizer_for_authorized_discount(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();
        Discount::create([
            'code' => 'MANUAL',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'requires_authorization' => true,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'MANUAL',
        ], $user);
    }

    public function test_quote_creation_increments_discount_usage(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();
        $discount = Discount::create([
            'code' => 'LIMITED',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'LIMITED',
        ], $user);

        $this->assertSame(1, $discount->fresh()->used_count);
    }

    public function test_price_history_keeps_superseded_prices(): void
    {
        $products = $this->baseProducts();
        $list = PriceList::create([
            'name' => 'لیست تاریخچه',
            'slug' => 'history-list',
            'is_active' => true,
        ]);

        ProductPrice::create([
            'price_list_id' => $list->id,
            'product_id' => $products['main']->id,
            'amount' => 1000000,
            'effective_from' => today()->subDays(10),
            'effective_to' => today()->yesterday(),
        ]);
        ProductPrice::create([
            'price_list_id' => $list->id,
            'product_id' => $products['main']->id,
            'amount' => 1100000,
            'effective_from' => today(),
        ]);

        $history = app(PricingService::class)->getPriceHistory($products['main']->id);
        $this->assertCount(2, $history);

        $current = app(PricingService::class)->resolveProductPrice($products['main']->id, 'history-list');
        $this->assertSame('1100000.00', $current['amount']);
    }
}
