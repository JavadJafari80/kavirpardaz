<?php

namespace Database\Seeders;

use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;

/**
 * سیدر استقرار. فقط داده پایه ماژول‌های روشن را می‌سازد و داده نمونه را صدا نمی‌زند.
 *
 * داده نمونه: php artisan db:seed --class=Database\\Seeders\\DemoDataSeeder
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
            \Packages\Pricing\Database\Seeders\PricingSystemSeeder::class,
            \Packages\Pricing\Database\Seeders\SoftwareProductImagesSeeder::class,
        ]);
        $this->seedModule('Site', [
            AboutPageSeeder::class,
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
