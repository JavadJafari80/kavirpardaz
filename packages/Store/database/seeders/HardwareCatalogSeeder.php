<?php

namespace Packages\Store\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * کاتالوگ کامل سخت‌افزار رسمی (دسته → محصول → مشخصات).
 * اجرای چندباره امن است و محصولات نرم‌افزاری Catalog را لمس نمی‌کند.
 *
 * php artisan db:seed --class="Packages\\Store\\Database\\Seeders\\HardwareCatalogSeeder"
 */
class HardwareCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            HardwareCategorySeeder::class,
            HardwareProductSeeder::class,
            HardwareProductSpecificationSeeder::class,
        ]);
    }
}
