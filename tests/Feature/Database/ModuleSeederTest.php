<?php

namespace Tests\Feature\Database;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Catalog\Models\ProductCategory;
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
    }

    public function test_disabled_module_is_not_seeded_by_demo_runner(): void
    {
        config()->set('modules.modules.Catalog', false);

        $this->seed(DemoDataSeeder::class);

        $this->assertFalse(ProductCategory::query()->where('slug', 'sepidar-accounting-demo')->exists());
    }
}
