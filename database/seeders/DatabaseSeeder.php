<?php

namespace Database\Seeders;

use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;

/**
 * سیدر تحویل. داده پایه، کاتالوگ واقعی، تصاویر و آموزش را می‌سازد.
 * سفارش، فروش و محصول نمایشی (CatalogDemo / StoreShopDemo) ساخته نمی‌شود.
 *
 * SmsPatternSeeder نام قدیمی SmsSystemSeeder است و اینجا جدا صدا زده نمی‌شود.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            AdminUsersSeeder::class,
            AdminSectionsSeeder::class,
            RoleAccessSeeder::class,
            DefaultUserRolesSeeder::class,
            ProvincesSeeder::class,
            CitiesSeeder::class,
            SiteSettingsSeeder::class,
            PaymentSettingsSeeder::class,
            SoftwareDocumentTemplateSeeder::class,
            SmsSystemSeeder::class,
        ]);

        $this->seedModule('Store', [
            \Packages\Store\Database\Seeders\StoreSettingsSeeder::class,
            \Packages\Store\Database\Seeders\HardwareCatalogSeeder::class,
        ]);
        $this->seedModule('Consultation', [
            \Packages\Consultation\Database\Seeders\ConsultationSettingsSeeder::class,
            \Packages\Consultation\Database\Seeders\ConsultationSeeder::class,
        ]);
        $this->seedModule('Catalog', [
            RahkaranProductsSeeder::class,
        ]);
        $this->seedModule('Pricing', [
            \Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder::class,
            \Packages\Pricing\Database\Seeders\PricingSystemSeeder::class,
            \Packages\Pricing\Database\Seeders\SoftwareProductImagesSeeder::class,
        ]);
        $this->seedModule('Catalog', [
            \Packages\Catalog\Database\Seeders\SepidarEducationalProductSeeder::class,
            \Packages\Catalog\Database\Seeders\SepidarBookProductSeeder::class,
        ]);
        $this->seedModule('Site', [
            AboutPageSeeder::class,
        ]);
        $this->seedModule('Nfc', [
            \Packages\Nfc\Database\Seeders\NfcModuleSeeder::class,
        ]);
        $this->seedModule('Education', [
            \Packages\Education\Database\Seeders\EducationSeeder::class,
            \Packages\Education\Database\Seeders\EducationVideoCatalogSeeder::class,
        ]);
    }

    /**
     * @param  list<class-string<Seeder>>  $seeders
     */
    private function seedModule(string $module, array $seeders): void
    {
        if (! app(ModuleManager::class)->isEnabled($module)) {
            return;
        }

        $this->call($seeders);
    }
}
