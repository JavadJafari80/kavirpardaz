<?php

namespace Tests\Feature\CRM;

use Packages\Catalog\Models\Discount;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPrice;
use Packages\Sales\Models\Quote;
use App\Models\User;
use Packages\Pricing\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteSnapshotTest extends TestCase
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
            'feature' => $create(['name' => 'ویژگی اختیاری', 'slug' => 'optional-feature', 'type' => Product::TYPE_OPTIONAL_FEATURE, 'base_price' => 250000]),
        ];
    }

    public function test_quote_preserves_price_snapshot_after_price_change(): void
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

        $products['main']->update(['base_price' => 999999999]);
        ProductPrice::create([
            'product_id' => $products['main']->id,
            'amount' => 50000,
            'effective_from' => today(),
        ]);

        $fresh = Quote::find($quote->id);
        $this->assertSame('2250000.00', $fresh->total_amount);
        $this->assertSame('2000000.00', $fresh->items->first()->line_total);
    }

    public function test_quote_number_is_unique(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();

        $quote1 = app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
        ], $user);

        $quote2 = app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
        ], $user);

        $this->assertNotSame($quote1->quote_number, $quote2->quote_number);
    }

    public function test_quote_status_transitions(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();

        $quote = app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
        ], $user);

        $this->assertSame(Quote::STATUS_DRAFT, $quote->status);

        $quote->update(['status' => Quote::STATUS_ACCEPTED]);
        $this->assertTrue($quote->isConvertible());

        $quote->update(['status' => Quote::STATUS_SENT]);
        $this->assertFalse($quote->isConvertible());
    }

    public function test_quote_discount_increments_usage(): void
    {
        $products = $this->baseProducts();
        $user = $this->makeUser();

        $discount = Discount::create([
            'code' => 'LIMITED-TEST',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'usage_limit' => 5,
            'effective_from' => today(),
            'is_active' => true,
        ]);

        app(PricingService::class)->createQuote([
            'items' => [['product_id' => $products['main']->id, 'quantity' => 1]],
            'discount_code' => 'LIMITED-TEST',
        ], $user);

        $this->assertSame(1, $discount->fresh()->used_count);
    }
}
