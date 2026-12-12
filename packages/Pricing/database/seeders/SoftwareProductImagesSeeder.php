<?php

namespace Packages\Pricing\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Syncs Dasht / Sepidar / Rahkaran campaign images (desktop + public paths)
 * and attaches them as product heroes/galleries.
 *
 * Safe to re-run on production after deploy: mirrors files from seeder data
 * into public/img/products and updates product.hero_image + product_images.
 */
class SoftwareProductImagesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DashtProductImagesSeeder::class,
            SoftwareBrandImagesSeeder::class,
        ]);
    }
}
