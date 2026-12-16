<?php

namespace Tests\Feature\Database;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Packages\Catalog\Database\Seeders\SepidarBookProductSeeder;
use Packages\Catalog\Database\Seeders\SepidarEducationalProductSeeder;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Sales\Models\Order;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StoreProduct;
use Tests\TestCase;

class ModuleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_skips_demo_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@admin.com')->first();
        $this->assertNotNull($admin);
        $password = $admin->password;
        $roles = Role::query()->count();

        $admin->forceFill(['name' => 'نام تغییرکرده'])->save();

        $this->seed(DatabaseSeeder::class);

        $admin->refresh();
        $this->assertSame('نام تغییرکرده', $admin->name);
        $this->assertSame($password, $admin->password);
        $this->assertSame($roles, Role::query()->count());
        $this->assertFalse(ProductCategory::query()->where('slug', 'sepidar-accounting-demo')->exists());
        $this->assertFalse(Product::query()->where('slug', 'sepidar-payroll-subsystem-demo')->exists());
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, StoreOrder::query()->count());

        $sepidar = Product::query()->where('slug', 'sepidar-erp-system-demo')->first();
        $this->assertNotNull($sepidar);
        $this->assertSame('نرم‌افزار حسابداری سپیدار', $sepidar->name);
        $this->assertNotNull($sepidar->hero_image);
        $this->assertFileExists(public_path($sepidar->hero_image));

        $this->assertTrue(Product::query()->where('slug', SepidarEducationalProductSeeder::SLUG)->exists());
        $this->assertTrue(Product::query()->where('slug', SepidarBookProductSeeder::SLUG)->exists());

        $hardwareImage = StoreProduct::query()->whereHas('images')->first();
        $this->assertNotNull($hardwareImage);
        $this->assertTrue(Storage::disk('public')->exists($hardwareImage->images()->value('path')));
    }

    public function test_disabled_module_is_not_seeded_by_demo_runner(): void
    {
        config()->set('modules.modules.Catalog', false);

        $this->seed(DemoDataSeeder::class);

        $this->assertFalse(ProductCategory::query()->where('slug', 'sepidar-accounting-demo')->exists());
    }
}
