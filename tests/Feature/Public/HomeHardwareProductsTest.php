<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreWarehouse;
use Tests\TestCase;

class HomeHardwareProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_lists_published_store_products_instead_of_placeholder_hardware(): void
    {
        StoreWarehouse::defaultWarehouse();

        $product = StoreProduct::create([
            'name' => 'بارکدخوان واقعی فروشگاه',
            'slug' => 'real-home-scanner',
            'sku' => 'HOME-REAL-1',
            'regular_price' => 1850000,
            'manage_stock' => true,
            'stock_qty' => 4,
            'stock_status' => StoreProduct::STOCK_IN,
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'product_type' => StoreProduct::TYPE_SIMPLE,
            'is_featured' => true,
        ]);

        StoreProduct::create([
            'name' => 'محصول پیش‌نویس پنهان',
            'slug' => 'hidden-draft-product',
            'sku' => 'HOME-DRAFT-1',
            'regular_price' => 1000,
            'manage_stock' => false,
            'stock_status' => StoreProduct::STOCK_IN,
            'publish_status' => StoreProduct::PUBLISH_DRAFT,
            'show_in_shop' => true,
            'product_type' => StoreProduct::TYPE_SIMPLE,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('محصولات فروشگاه')
            ->assertSee('hw-products-rail', false)
            ->assertSee($product->name)
            ->assertSee(route('shop.product', $product->slug), false)
            ->assertDontSee('تجهیزات سخت‌افزاری منتخب و سازگار')
            ->assertDontSee('صندوق فروشگاهی لمسی صنعتی')
            ->assertDontSee('محصول پیش‌نویس پنهان');
    }
}
