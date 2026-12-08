<?php

namespace Packages\Store\Database\Seeders;

use Packages\Store\Database\Seeders\Concerns\LoadsHardwareCatalog;
use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * دسته‌بندی و برند رسمی سخت‌افزار از سایت مرجع kavirpardaz.com
 *
 * php artisan db:seed --class="Packages\\Store\\Database\\Seeders\\HardwareCategorySeeder"
 */
class HardwareCategorySeeder extends Seeder
{
    use LoadsHardwareCatalog;

    public function run(): void
    {
        $catalog = $this->hardwareCatalog();

        $categories = [];
        foreach ($catalog['categories'] as $row) {
            $parentId = null;
            if (! empty($row['parent_slug'])) {
                $parentId = $categories[$row['parent_slug']]->id
                    ?? StoreCategory::withTrashed()->where('slug', $row['parent_slug'])->value('id');
            }

            $category = StoreCategory::withTrashed()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'parent_id' => $parentId,
                    'name' => $row['name'],
                    'description' => 'دسته سخت‌افزاری مطابق فروشگاه رسمی کویر پرداز ارگ',
                    'is_active' => (bool) ($row['is_active'] ?? true),
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'meta_title' => $row['name'].' | فروشگاه سخت‌افزار کویر پرداز ارگ',
                ]
            );
            if ($category->trashed()) {
                $category->restore();
            }
            $categories[$row['slug']] = $category;
        }

        $brands = [];
        foreach ($catalog['products'] as $product) {
            $name = $product['brand'] ?? null;
            if (! $name) {
                continue;
            }
            $brands[$name] = true;
        }

        $sort = 1;
        foreach (array_keys($brands) as $brandName) {
            $slug = 'hw-brand-'.Str::slug($brandName);
            $brand = StoreBrand::withTrashed()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $brandName,
                    'description' => 'برند '.$brandName.' در کاتالوگ سخت‌افزار رسمی',
                    'is_active' => true,
                    'sort_order' => $sort++,
                    'meta_title' => $brandName,
                ]
            );
            if ($brand->trashed()) {
                $brand->restore();
            }
        }

        $this->command?->info('HardwareCategorySeeder: '.count($categories).' دسته و '.count($brands).' برند.');
    }
}
