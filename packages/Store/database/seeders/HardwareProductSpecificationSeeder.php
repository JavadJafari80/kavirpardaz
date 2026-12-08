<?php

namespace Packages\Store\Database\Seeders;

use Packages\Store\Database\Seeders\Concerns\LoadsHardwareCatalog;
use Packages\Store\Models\StoreAttribute;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductAttributeValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * مشخصات فنی ساختاریافته از catalog.json
 *
 * فقط وقتی محصول هنوز مشخصه‌ای ندارد پر می‌شود تا ویرایش مدیر بازنویسی نشود.
 *
 * php artisan db:seed --class="Packages\\Store\\Database\\Seeders\\HardwareProductSpecificationSeeder"
 */
class HardwareProductSpecificationSeeder extends Seeder
{
    use LoadsHardwareCatalog;

    public function run(): void
    {
        $catalog = $this->hardwareCatalog();
        $attrCache = [];
        $linked = 0;
        $skipped = 0;

        DB::transaction(function () use ($catalog, &$attrCache, &$linked, &$skipped) {
            foreach ($catalog['products'] as $row) {
                $product = StoreProduct::withTrashed()->where('sku', $row['sku'])->first();
                if (! $product) {
                    continue;
                }

                if ($product->attributeValues()->exists()) {
                    $skipped++;
                    continue;
                }

                $specs = $row['specifications'] ?? [];
                if (! empty($row['model'])) {
                    array_unshift($specs, ['label' => 'مدل', 'value' => $row['model']]);
                }
                if (! empty($row['brand'])) {
                    array_unshift($specs, ['label' => 'برند', 'value' => $row['brand']]);
                }

                $sort = 0;
                foreach ($specs as $spec) {
                    $label = trim((string) ($spec['label'] ?? ''));
                    $value = trim((string) ($spec['value'] ?? ''));
                    if ($label === '' || $value === '') {
                        continue;
                    }

                    $attrSlug = 'hw-spec-'.Str::slug(mb_substr($label, 0, 60));
                    if ($attrSlug === 'hw-spec-') {
                        $attrSlug = 'hw-spec-'.substr(sha1($label), 0, 10);
                    }

                    if (! isset($attrCache[$attrSlug])) {
                        $attribute = StoreAttribute::withTrashed()->updateOrCreate(
                            ['slug' => $attrSlug],
                            [
                                'name' => mb_substr($label, 0, 120),
                                'description' => 'مشخصه فنی سخت‌افزار',
                                'type' => StoreAttribute::TYPE_TEXT,
                                'is_active' => true,
                                'is_filterable' => false,
                                'show_on_product' => true,
                                'sort_order' => 100 + count($attrCache),
                            ]
                        );
                        if ($attribute->trashed()) {
                            $attribute->restore();
                        }
                        $attrCache[$attrSlug] = $attribute;
                    }

                    StoreProductAttributeValue::create([
                        'product_id' => $product->id,
                        'attribute_id' => $attrCache[$attrSlug]->id,
                        'attribute_value_id' => null,
                        'custom_value' => mb_substr($value, 0, 250),
                        'sort_order' => $sort++,
                        'show_on_product' => true,
                        'is_filterable' => false,
                    ]);
                    $linked++;
                }
            }
        });

        $this->command?->info("HardwareProductSpecificationSeeder: linked={$linked} skipped_existing={$skipped}");
    }
}
