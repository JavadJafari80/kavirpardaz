<?php

namespace Tests\Unit\Admin;

use App\Services\Admin\CoreMaintenanceService;
use Tests\TestCase;

class CoreMaintenanceServiceTest extends TestCase
{
    public function test_storage_link_status_reports_structure(): void
    {
        $status = app(CoreMaintenanceService::class)->storageLinkStatus();

        $this->assertArrayHasKey('ok', $status);
        $this->assertArrayHasKey('status', $status);
        $this->assertArrayHasKey('label', $status);
        $this->assertArrayHasKey('detail', $status);
        $this->assertArrayHasKey('link', $status);
        $this->assertArrayHasKey('target', $status);
        $this->assertArrayHasKey('mode', $status);
    }

    public function test_ensure_storage_link_creates_or_keeps_healthy_link(): void
    {
        $result = app(CoreMaintenanceService::class)->ensureStorageLink();

        $this->assertArrayHasKey('ok', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertTrue(is_dir(storage_path('app/public')));
        $this->assertTrue($result['ok'], $result['message']."\n".$result['output']);
        $this->assertContains($result['status']['status'], ['healthy', 'direct_public']);
    }

    public function test_run_seeder_rejects_unknown_class(): void
    {
        $result = app(CoreMaintenanceService::class)->runSeeder('App\\Evil\\Seeder');

        $this->assertFalse($result['ok']);
        $this->assertSame('کلاس سیدر مجاز نیست.', $result['message']);
    }

    public function test_run_seeder_rejects_fake_catalog_seeders(): void
    {
        $service = app(CoreMaintenanceService::class);

        foreach ([
            \Database\Seeders\DemoDataSeeder::class,
            \Packages\Catalog\Database\Seeders\CatalogDemoSeeder::class,
            \Packages\Store\Database\Seeders\StoreShopDemoSeeder::class,
        ] as $class) {
            $result = $service->runSeeder($class);
            $this->assertFalse($result['ok']);
            $this->assertStringContainsString('نمایشی', $result['message']);
        }

        $this->assertArrayHasKey(\Database\Seeders\DatabaseSeeder::class, $service->availableSeeders());
        $this->assertArrayHasKey(\Packages\Catalog\Database\Seeders\SepidarBookProductSeeder::class, $service->availableSeeders());
        $this->assertArrayHasKey(\Packages\Nfc\Database\Seeders\NfcModuleSeeder::class, $service->availableSeeders());
        $this->assertArrayNotHasKey(\Database\Seeders\DemoDataSeeder::class, $service->availableSeeders());
    }

    public function test_software_product_images_seeder_is_allowlisted(): void
    {
        $result = app(CoreMaintenanceService::class)->runSeeder(
            \Packages\Pricing\Database\Seeders\SoftwareProductImagesSeeder::class
        );

        // Without a migrated catalog DB this may still fail later; allowlist must not reject it.
        $this->assertNotSame('کلاس سیدر مجاز نیست.', $result['message']);
        $this->assertNotSame('کلاس سیدر پیدا نشد.', $result['message']);
    }

    public function test_npm_build_status_reports_structure(): void
    {
        $status = app(CoreMaintenanceService::class)->npmBuildStatus();

        $this->assertArrayHasKey('npm', $status);
        $this->assertArrayHasKey('package_json', $status);
        $this->assertArrayHasKey('node_modules', $status);
        $this->assertArrayHasKey('label', $status);
        $this->assertArrayHasKey('detail', $status);
        $this->assertTrue($status['package_json']);
    }
}
