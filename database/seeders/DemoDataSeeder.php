<?php

namespace Database\Seeders;

use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;

/**
 * داده نمونه توسعه و نمایش. در Production اجرا نشود.
 *
 * php artisan db:seed --class=Database\\Seeders\\DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedModule('Catalog', [
            \Packages\Catalog\Database\Seeders\CatalogDemoSeeder::class,
        ]);
        $this->seedModule('Pricing', [
            \Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder::class,
        ]);
        $this->seedModule('Store', [
            \Packages\Store\Database\Seeders\HardwareCatalogSeeder::class,
        ]);
        $this->seedModule('Articles', [
            \Packages\Articles\Database\Seeders\ArticlesDemoSeeder::class,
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
