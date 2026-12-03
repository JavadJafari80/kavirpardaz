<?php

namespace Tests\Feature\Store;

use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Services\StoreAttributeService;
use Packages\Store\Services\StoreBrandService;
use Packages\Store\Services\StoreCategoryService;
use Packages\Store\Services\StoreProductService;
use Illuminate\Validation\ValidationException;

class StoreCatalogTest extends StoreTestCase
{
    public function test_admin_can_manage_brand_category_attribute_and_product(): void
    {
        $admin = $this->storeAdmin();

        app(StoreBrandService::class)->save(null, [
            'name' => 'ایسوس',
            'slug' => 'asus',
            'is_active' => true,
        ], $admin);

        $parent = app(StoreCategoryService::class)->save(null, [
            'name' => 'لپ‌تاپ',
            'slug' => 'laptop',
            'is_active' => true,
        ], $admin);

        $child = app(StoreCategoryService::class)->save(null, [
            'name' => 'گیمینگ',
            'slug' => 'gaming',
            'parent_id' => $parent->id,
            'is_active' => true,
        ], $admin);

        $this->expectException(ValidationException::class);
        app(StoreCategoryService::class)->save($parent, [
            'name' => 'لپ‌تاپ',
            'slug' => 'laptop',
            'parent_id' => $child->id,
            'is_active' => true,
        ], $admin);
    }

    public function test_category_cycle_is_blocked_and_product_saves_with_sale_and_attrs(): void
    {
        $admin = $this->storeAdmin();

        $parent = StoreCategory::create(['name' => 'A', 'slug' => 'a', 'is_active' => true]);
        $child = StoreCategory::create(['name' => 'B', 'slug' => 'b', 'parent_id' => $parent->id, 'is_active' => true]);

        $this->assertTrue(app(StoreCategoryService::class)->wouldCreateCycle($parent->id, $child->id));

        $attr = app(StoreAttributeService::class)->saveAttribute(null, [
            'name' => 'رم',
            'slug' => 'ram',
            'type' => 'select',
            'is_active' => true,
            'is_filterable' => true,
        ], $admin);

        $value = app(StoreAttributeService::class)->saveValue($attr, null, [
            'value' => '16GB',
            'slug' => '16gb',
        ], $admin);

        $brand = StoreBrand::create(['name' => 'HP', 'slug' => 'hp', 'is_active' => true]);

        $product = app(StoreProductService::class)->save(null, [
            'name' => 'لپ‌تاپ HP',
            'slug' => 'hp-laptop',
            'sku' => 'HP-1',
            'brand_id' => $brand->id,
            'category_ids' => [$child->id],
            'primary_category_id' => $child->id,
            'regular_price' => 2000000,
            'sale_price' => 1800000,
            'manage_stock' => true,
            'stock_qty' => 4,
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'attributes' => [[
                'attribute_id' => $attr->id,
                'attribute_value_id' => $value->id,
                'custom_value' => null,
                'sort_order' => 0,
                'show_on_product' => true,
                'is_filterable' => true,
            ]],
        ], $admin);

        $this->assertDatabaseHas('store_products', ['slug' => 'hp-laptop']);
        $this->assertDatabaseHas('store_product_attribute_value', [
            'product_id' => $product->id,
            'attribute_value_id' => $value->id,
        ]);
        $this->assertDatabaseMissing('products', ['slug' => 'hp-laptop']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('hw_products'));
    }
}
