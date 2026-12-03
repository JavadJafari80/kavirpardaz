<?php

namespace Tests\Feature\Catalog;

use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use App\Models\Role;
use Packages\Settings\Models\Setting;
use App\Models\User;
use Packages\Catalog\Services\ProductCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $role = Role::create(['role_name' => 'مدیر', 'role_type' => 'admin']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_category_can_be_created_and_retrieved(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = $catalog->createCategory([
            'name' => 'نرم‌افزارهای حسابداری',
            'slug' => 'accounting-software',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('product_categories', [
            'id' => $category->id,
            'name' => 'نرم‌افزارهای حسابداری',
            'slug' => 'accounting-software',
            'is_active' => true,
        ]);
    }

    public function test_category_slug_is_auto_generated_when_empty(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = $catalog->createCategory([
            'name' => 'خدمات ابری',
        ]);

        $this->assertSame('خدمات-ابری', $category->slug);
    }

    public function test_category_can_be_toggled_active_inactive(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = $catalog->createCategory([
            'name' => 'تست فعال/غیرفعال',
            'slug' => 'test-toggle',
            'is_active' => true,
        ]);

        $toggled = $catalog->toggleCategory($category);

        $this->assertFalse($toggled->is_active);
        $this->assertFalse(ProductCategory::find($category->id)->is_active);

        $toggledAgain = $catalog->toggleCategory($toggled);
        $this->assertTrue($toggledAgain->is_active);
    }

    public function test_category_with_children_cannot_be_deleted(): void
    {
        $catalog = app(ProductCatalogService::class);

        $parent = $catalog->createCategory([
            'name' => 'والد',
            'slug' => 'parent-category',
        ]);

        $catalog->createCategory([
            'name' => 'فرزند',
            'slug' => 'child-category',
            'parent_id' => $parent->id,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $catalog->deleteCategory($parent);

        $this->assertDatabaseHas('product_categories', ['id' => $parent->id]);
    }

    public function test_product_crud_lifecycle(): void
    {
        $catalog = app(ProductCatalogService::class);

        $category = ProductCategory::create([
            'name' => 'دسته تست',
            'slug' => 'test-category',
            'is_active' => true,
        ]);

        $product = $catalog->createProduct([
            'category_id' => $category->id,
            'type' => Product::TYPE_SOFTWARE,
            'sku' => 'PRD-001',
            'name' => 'محصول تستی',
            'slug' => 'test-product',
            'base_price' => 1250000,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'محصول تستی']);

        $updated = $catalog->updateProduct($product, [
            'name' => 'محصول تستی بروزرسانی‌شده',
            'base_price' => 1500000,
        ]);

        $this->assertSame('محصول تستی بروزرسانی‌شده', $updated->fresh()->name);
        $this->assertSame(1500000.0, (float) $updated->fresh()->base_price);

        $catalog->toggleProduct($product);
        $this->assertFalse(Product::find($product->id)->is_active);

        $catalog->deleteProduct($product);
        $this->assertNull(Product::find($product->id));
        $this->assertNotNull(Product::withTrashed()->find($product->id));
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_product_slug_must_be_unique(): void
    {
        $catalog = app(ProductCatalogService::class);

        $catalog->createProduct([
            'name' => 'محصول الف',
            'slug' => 'unique-slug',
            'is_active' => true,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $catalog->createProduct([
            'name' => 'محصول ب',
            'slug' => 'unique-slug',
            'is_active' => true,
        ]);
    }

    public function test_setting_can_be_persisted(): void
    {
        Setting::set('site_title', 'نمونة');
        $this->assertSame('نمونة', Setting::get('site_title'));
    }
}
