<?php

namespace Packages\Store\Database\Seeders;

use Packages\Store\Database\Seeders\Concerns\LoadsHardwareCatalog;
use Packages\Store\Models\StoreAttribute;
use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreOrderItem;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductImage;
use Packages\Store\Models\StoreWarehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * محصولات سخت‌افزاری رسمی از سایت مرجع.
 *
 * - ایجاد محصول جدید: تمام فیلدهای رسمی از catalog.json
 * - محصول موجود: فقط هویت مرجع و فیلدهای خالی همگام می‌شوند؛ تغییرات مدیر بازنویسی نمی‌شود
 *
 * php artisan db:seed --class="Packages\\Store\\Database\\Seeders\\HardwareProductSeeder"
 */
class HardwareProductSeeder extends Seeder
{
    use LoadsHardwareCatalog;

    public function run(): void
    {
        StoreWarehouse::defaultWarehouse();
        $catalog = $this->hardwareCatalog();

        $this->cleanupLegacyDemoCatalog();

        $brands = StoreBrand::withTrashed()
            ->where('slug', 'like', 'hw-brand-%')
            ->get()
            ->keyBy(fn (StoreBrand $b) => mb_strtolower($b->name));

        $categories = StoreCategory::withTrashed()
            ->where('slug', 'like', 'hw-%')
            ->get()
            ->keyBy('slug');

        $featuredBudget = ['hw-scanner' => 3, 'hw-printer' => 4, 'hw-time-attendance-device' => 3, 'hw-smart-door-lock' => 2];
        $featuredUsed = [];
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($catalog, $brands, $categories, &$featuredUsed, $featuredBudget, &$created, &$updated) {
            foreach ($catalog['products'] as $index => $row) {
                $brandId = null;
                if (! empty($row['brand'])) {
                    $key = mb_strtolower($row['brand']);
                    $brandId = $brands[$key]->id ?? null;
                }

                $isFeatured = false;
                $catSlug = $row['category_slug'];
                if (isset($featuredBudget[$catSlug])) {
                    $used = $featuredUsed[$catSlug] ?? 0;
                    if ($used < $featuredBudget[$catSlug]) {
                        $isFeatured = true;
                        $featuredUsed[$catSlug] = $used + 1;
                    }
                }

                $description = $this->composeDescription($row);
                $existing = StoreProduct::withTrashed()->where('sku', $row['sku'])->first();

                if (! $existing) {
                    $product = StoreProduct::create([
                        'brand_id' => $brandId,
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'sku' => $row['sku'],
                        'barcode' => $row['model'] ?? null,
                        'short_description' => $row['short_description'] ?? null,
                        'description' => $description,
                        'regular_price' => 0,
                        'sale_price' => null,
                        'manage_stock' => false,
                        'stock_qty' => 0,
                        'stock_status' => StoreProduct::STOCK_IN,
                        'allow_backorder' => false,
                        'publish_status' => ($row['is_active'] ?? true) ? StoreProduct::PUBLISH_PUBLISHED : StoreProduct::PUBLISH_DISABLED,
                        'show_in_shop' => (bool) ($row['is_active'] ?? true),
                        'is_featured' => $isFeatured,
                        'product_type' => StoreProduct::TYPE_SIMPLE,
                        'meta_title' => $row['name'],
                        'meta_description' => mb_substr((string) ($row['short_description'] ?? $row['name']), 0, 160),
                        'canonical_url' => $row['reference_url'] ?? null,
                        'sort_order' => (int) ($row['sort_order'] ?? ($index + 1)),
                    ]);
                    $created++;
                    $this->syncCategories($product, $row, $categories, force: true);
                    $this->syncPrimaryImage($product, $row, force: true);
                    continue;
                }

                $product = $existing;
                if ($product->trashed()) {
                    // فقط بازیابی نرم؛ وضعیت انتشار را مدیر قبلاً تعیین کرده
                    $product->restore();
                }

                // هویت رسمی مرجع — همیشه همگام
                $product->fill([
                    'sku' => $row['sku'],
                    'slug' => $row['slug'],
                    'canonical_url' => $row['reference_url'] ?? $product->canonical_url,
                ]);

                // فیلدهای محتوا فقط اگر خالی باشند (حفظ ویرایش مدیر)
                if ($this->isBlank($product->name)) {
                    $product->name = $row['name'];
                }
                if ($this->isBlank($product->barcode) && ! empty($row['model'])) {
                    $product->barcode = $row['model'];
                }
                if ($this->isBlank($product->short_description) && ! empty($row['short_description'])) {
                    $product->short_description = $row['short_description'];
                }
                if ($this->isBlank($product->description) && $description !== '') {
                    $product->description = $description;
                }
                if ($this->isBlank($product->meta_title)) {
                    $product->meta_title = $row['name'];
                }
                if ($this->isBlank($product->meta_description)) {
                    $product->meta_description = mb_substr((string) ($row['short_description'] ?? $row['name']), 0, 160);
                }
                if (! $product->brand_id && $brandId) {
                    $product->brand_id = $brandId;
                }

                $product->save();
                $updated++;

                // دسته‌ها فقط وقتی هنوز وصل نشده‌اند
                if ($product->categories()->count() === 0) {
                    $this->syncCategories($product, $row, $categories, force: true);
                }

                // تصویر فقط وقتی گالری خالی است
                $this->syncPrimaryImage($product, $row, force: false);
            }

            // محصولات حذف‌شده از catalog که سفارش ندارند را حذف نکن اگر مدیر نگه داشته؛
            // فقط رکوردهای hw-* که در catalog نیستند و سفارش ندارند و هنوز منتشرند را مخفی نکن —
            // حذف فیزیکی فقط برای slugهای قدیمی مهاجرت (عدم تطابق sku/slug پس از rename).
            $keepSkus = collect($catalog['products'])->pluck('sku')->all();
            $keepSlugs = collect($catalog['products'])->pluck('slug')->all();
            StoreProduct::withTrashed()
                ->where(function ($q) {
                    $q->where('slug', 'like', 'hw-%')->orWhere('sku', 'like', 'HW-%');
                })
                ->whereNotIn('sku', $keepSkus)
                ->whereNotIn('slug', $keepSlugs)
                ->get()
                ->each(function (StoreProduct $stale) {
                    if (StoreOrderItem::query()->where('product_id', $stale->id)->exists()) {
                        $stale->update([
                            'publish_status' => StoreProduct::PUBLISH_DISABLED,
                            'show_in_shop' => false,
                            'is_featured' => false,
                        ]);
                        if (! $stale->trashed()) {
                            $stale->delete();
                        }

                        return;
                    }
                    $stale->forceDelete();
                });
        });

        $this->command?->info("HardwareProductSeeder: created={$created} updated={$updated} catalog=".count($catalog['products']));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Collection<string, StoreCategory>|array<string, StoreCategory>  $categories
     */
    private function syncCategories(StoreProduct $product, array $row, Collection|array $categories, bool $force): void
    {
        if (! $force && $product->categories()->count() > 0) {
            return;
        }

        $categories = $categories instanceof Collection ? $categories : collect($categories);

        $sync = [];
        $primaryId = $categories->get($row['category_slug'])?->id;
        if ($primaryId) {
            $sync[$primaryId] = ['is_primary' => true];
        }
        foreach ($row['extra_category_slugs'] ?? [] as $extraSlug) {
            $extraId = $categories->get($extraSlug)?->id;
            if ($extraId && $extraId !== $primaryId) {
                $sync[$extraId] = ['is_primary' => false];
            }
        }
        $rootId = $categories->get('hw-hardware-sales')?->id;
        if ($rootId && ! isset($sync[$rootId])) {
            $sync[$rootId] = ['is_primary' => false];
        }
        if ($sync) {
            $product->categories()->sync($sync);
        }
    }

    /**
     * حذف امن کاتالوگ نمایشی قبلی؛ سفارش‌های تاریخی حفظ می‌شوند.
     */
    public function cleanupLegacyDemoCatalog(): void
    {
        $demoProducts = StoreProduct::withTrashed()
            ->where(function ($q) {
                $q->where('slug', 'like', 'store-demo-%')
                    ->orWhere('sku', 'like', 'ST-%');
            })
            ->get();

        $soft = 0;
        $hard = 0;
        foreach ($demoProducts as $product) {
            $hasOrders = StoreOrderItem::query()->where('product_id', $product->id)->exists();
            if ($hasOrders) {
                $product->update([
                    'publish_status' => StoreProduct::PUBLISH_DISABLED,
                    'show_in_shop' => false,
                    'is_featured' => false,
                ]);
                if (! $product->trashed()) {
                    $product->delete();
                }
                $soft++;
                continue;
            }

            foreach ($product->images as $image) {
                if ($image->path) {
                    Storage::disk('public')->delete($image->path);
                }
                if ($image->thumb_path && $image->thumb_path !== $image->path) {
                    Storage::disk('public')->delete($image->thumb_path);
                }
            }
            $product->forceDelete();
            $hard++;
        }

        StoreCategory::withTrashed()
            ->where('slug', 'like', 'store-demo-%')
            ->get()
            ->each(function (StoreCategory $cat) {
                $stillUsed = DB::table('store_category_product')->where('category_id', $cat->id)->exists();
                if ($stillUsed) {
                    $cat->update(['is_active' => false]);

                    return;
                }
                $cat->forceDelete();
            });

        StoreBrand::withTrashed()
            ->where('slug', 'like', 'store-demo-%')
            ->get()
            ->each(function (StoreBrand $brand) {
                if ($brand->products()->withTrashed()->exists()) {
                    $brand->update(['is_active' => false]);

                    return;
                }
                $brand->forceDelete();
            });

        StoreAttribute::withTrashed()
            ->where('slug', 'like', 'store-demo-%')
            ->get()
            ->each(function (StoreAttribute $attribute) {
                $attribute->update(['is_active' => false, 'is_filterable' => false, 'show_on_product' => false]);
                if (! $attribute->trashed()) {
                    $attribute->delete();
                }
            });

        $this->command?->info("Hardware cleanup: forceDeleted={$hard}, softDeletedWithOrders={$soft}");
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function composeDescription(array $row): string
    {
        $html = (string) ($row['description_html'] ?? '');
        $features = $row['features'] ?? [];
        if ($features && ! str_contains($html, '<ul')) {
            $html .= '<h3>ویژگی‌ها</h3><ul>';
            foreach ($features as $feature) {
                $html .= '<li>'.e($feature).'</li>';
            }
            $html .= '</ul>';
        }

        $apps = $row['applications'] ?? [];
        if ($apps) {
            $html .= '<h3>کاربردها</h3><ul>';
            foreach ($apps as $app) {
                $html .= '<li>'.e($app).'</li>';
            }
            $html .= '</ul>';
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function syncPrimaryImage(StoreProduct $product, array $row, bool $force = false): void
    {
        $relative = $row['image'] ?? null;
        if (! $relative) {
            return;
        }

        if (! $force && $product->images()->exists()) {
            return;
        }

        $source = $this->hardwareDataPath($relative);
        if (! is_file($source)) {
            return;
        }

        $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION) ?: 'jpg');
        $destRel = 'store/hardware/'.$product->slug.'.'.$ext;
        $destAbs = Storage::disk('public')->path($destRel);
        File::ensureDirectoryExists(dirname($destAbs));
        if (! is_file($destAbs) || filesize($destAbs) !== filesize($source)) {
            File::copy($source, $destAbs);
        }

        $existing = StoreProductImage::query()
            ->where('product_id', $product->id)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->first();

        if ($existing) {
            if ($force) {
                $existing->update([
                    'path' => $destRel,
                    'thumb_path' => $destRel,
                    'alt' => $product->name,
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }
        } else {
            StoreProductImage::create([
                'product_id' => $product->id,
                'path' => $destRel,
                'thumb_path' => $destRel,
                'alt' => $product->name,
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        if ($force || $this->isBlank($product->og_image_path)) {
            $product->update(['og_image_path' => $destRel]);
        }
    }

    private function isBlank(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim(strip_tags($value)) === '';
        }

        return false;
    }
}
