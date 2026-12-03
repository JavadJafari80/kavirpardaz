<?php

namespace Tests\Feature\Store;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreWarehouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class StoreTestCase extends TestCase
{
    use RefreshDatabase;

    protected function storeAdmin(): User
    {
        $role = Role::create(['role_name' => 'مدیر فروشگاه', 'role_type' => 'admin']);
        $section = AdminSection::create(['name' => 'فروشگاه سخت‌افزار', 'icon' => 'fas fa-store']);

        foreach ([
            'admin/store/dashboard',
            'admin/store/products',
            'admin/store/products/create',
            'admin/store/categories',
            'admin/store/attributes',
            'admin/store/brands',
            'admin/store/orders',
            'admin/store/inventory',
            'admin/store/reviews',
            'admin/store/coupons',
            'admin/store/shipping-methods',
            'admin/store/settings',
        ] as $link) {
            $sub = AdminSubsection::create([
                'name' => $link,
                'link' => '/'.$link,
                'icon' => 'fas fa-tag',
                'section_id' => $section->id,
            ]);
            $sub->roles()->attach($role->id);
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    protected function makePublishedProduct(array $overrides = []): StoreProduct
    {
        StoreWarehouse::defaultWarehouse();

        return StoreProduct::create(array_merge([
            'name' => 'محصول فروشگاه',
            'slug' => 'store-product-'.uniqid(),
            'sku' => 'ST-'.uniqid(),
            'regular_price' => 500000,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StoreProduct::STOCK_IN,
            'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
            'show_in_shop' => true,
            'product_type' => StoreProduct::TYPE_SIMPLE,
        ], $overrides));
    }
}
