<?php

namespace Packages\Store\Database\Seeders;

use Packages\Store\Models\StoreAttribute;
use Packages\Store\Models\StoreAttributeValue;
use Packages\Store\Models\StoreBrand;
use Packages\Store\Models\StoreCategory;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductAttributeValue;
use Packages\Store\Models\StoreShippingMethod;
use Packages\Store\Models\StoreWarehouse;
use Packages\Store\Services\StoreInventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * داده نمایشی قدیمی فروشگاه (لپ‌تاپ/مانیتور ساختگی).
 * کاتالوگ رسمی: HardwareCatalogSeeder — این seeder را در Production اجرا نکنید.
 *
 * php artisan db:seed --class="Packages\\Store\\Database\\Seeders\\StoreShopDemoSeeder"
 */
class StoreShopDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->warn('StoreShopDemoSeeder داده نمایشی می‌سازد؛ برای کاتالوگ رسمی از HardwareCatalogSeeder استفاده کنید.');

        DB::transaction(function () {
            StoreWarehouse::defaultWarehouse();

            $brands = $this->seedBrands();
            $categories = $this->seedCategories();
            $attributes = $this->seedAttributes($categories);
            $this->seedShippingMethods();
            $this->seedProducts($brands, $categories, $attributes);
        });

        $this->command?->info('StoreShopDemoSeeder: برند، دسته، ویژگی و محصول فروشگاه seed شد.');
    }

    private function seedBrands(): array
    {
        $items = [
            ['name' => 'ایسوس', 'slug' => 'store-demo-asus', 'website' => 'https://www.asus.com'],
            ['name' => 'اچ‌پی', 'slug' => 'store-demo-hp', 'website' => 'https://www.hp.com'],
            ['name' => 'لنوو', 'slug' => 'store-demo-lenovo', 'website' => 'https://www.lenovo.com'],
            ['name' => 'دل', 'slug' => 'store-demo-dell', 'website' => 'https://www.dell.com'],
            ['name' => 'سامسونگ', 'slug' => 'store-demo-samsung', 'website' => 'https://www.samsung.com'],
            ['name' => 'کینگزتون', 'slug' => 'store-demo-kingston', 'website' => 'https://www.kingston.com'],
            ['name' => 'وسترن دیجیتال', 'slug' => 'store-demo-wd', 'website' => 'https://www.westerndigital.com'],
            ['name' => 'لاجی‌تک', 'slug' => 'store-demo-logitech', 'website' => 'https://www.logitech.com'],
        ];

        $brands = [];
        foreach ($items as $i => $row) {
            $brand = StoreBrand::withTrashed()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'website' => $row['website'],
                    'description' => 'برند نمایشی '.$row['name'].' برای فروشگاه سخت‌افزار',
                    'is_active' => true,
                    'sort_order' => $i + 1,
                    'meta_title' => $row['name'],
                ]
            );
            if ($brand->trashed()) {
                $brand->restore();
            }
            $brands[$row['slug']] = $brand;
        }

        return $brands;
    }

    private function seedCategories(): array
    {
        $tree = [
            'store-demo-laptops' => [
                'name' => 'لپ‌تاپ',
                'children' => [
                    'store-demo-laptops-gaming' => 'گیمینگ',
                    'store-demo-laptops-office' => 'اداری',
                    'store-demo-laptops-ultrabook' => 'اولترابوک',
                ],
            ],
            'store-demo-desktops' => [
                'name' => 'کامپیوتر رومیزی',
                'children' => [
                    'store-demo-desktops-allinone' => 'آل‌این‌وان',
                    'store-demo-desktops-tower' => 'کیس آماده',
                ],
            ],
            'store-demo-storage' => [
                'name' => 'حافظه و ذخیره‌سازی',
                'children' => [
                    'store-demo-storage-ssd' => 'SSD',
                    'store-demo-storage-hdd' => 'HDD',
                    'store-demo-storage-ram' => 'رم',
                ],
            ],
            'store-demo-peripherals' => [
                'name' => 'لوازم جانبی',
                'children' => [
                    'store-demo-peripherals-keyboard' => 'کیبورد و ماوس',
                    'store-demo-peripherals-monitor' => 'مانیتور',
                ],
            ],
        ];

        $categories = [];
        $sort = 1;
        foreach ($tree as $parentSlug => $node) {
            $parent = StoreCategory::withTrashed()->updateOrCreate(
                ['slug' => $parentSlug],
                [
                    'parent_id' => null,
                    'name' => $node['name'],
                    'description' => 'دسته نمایشی '.$node['name'],
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
            if ($parent->trashed()) {
                $parent->restore();
            }
            $categories[$parentSlug] = $parent;

            $childSort = 1;
            foreach ($node['children'] as $childSlug => $childName) {
                $child = StoreCategory::withTrashed()->updateOrCreate(
                    ['slug' => $childSlug],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'description' => 'زیردسته نمایشی '.$childName,
                        'is_active' => true,
                        'sort_order' => $childSort++,
                    ]
                );
                if ($child->trashed()) {
                    $child->restore();
                }
                $categories[$childSlug] = $child;
            }
        }

        return $categories;
    }

    private function seedAttributes(array $categories): array
    {
        $defs = [
            'store-demo-attr-ram' => [
                'name' => 'حافظه رم',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['8GB', '16GB', '32GB', '64GB'],
                'categories' => ['store-demo-laptops', 'store-demo-desktops'],
            ],
            'store-demo-attr-storage' => [
                'name' => 'ظرفیت ذخیره‌سازی',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['256GB', '512GB', '1TB', '2TB'],
                'categories' => ['store-demo-laptops', 'store-demo-desktops', 'store-demo-storage'],
            ],
            'store-demo-attr-cpu' => [
                'name' => 'پردازنده',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['Core i5', 'Core i7', 'Core i9', 'Ryzen 5', 'Ryzen 7'],
                'categories' => ['store-demo-laptops', 'store-demo-desktops'],
            ],
            'store-demo-attr-screen' => [
                'name' => 'اندازه صفحه',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['13.3 اینچ', '14 اینچ', '15.6 اینچ', '17.3 اینچ', '24 اینچ', '27 اینچ'],
                'categories' => ['store-demo-laptops', 'store-demo-peripherals-monitor'],
            ],
            'store-demo-attr-color' => [
                'name' => 'رنگ',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['مشکی', 'نقره‌ای', 'خاکستری', 'سفید'],
                'categories' => ['store-demo-laptops', 'store-demo-peripherals'],
            ],
            'store-demo-attr-warranty' => [
                'name' => 'گارانتی',
                'type' => StoreAttribute::TYPE_SELECT,
                'values' => ['۱۸ ماه', '۲۴ ماه', '۳۶ ماه'],
                'categories' => [
                    'store-demo-laptops',
                    'store-demo-desktops',
                    'store-demo-storage',
                    'store-demo-peripherals',
                ],
            ],
        ];

        $out = [];
        $sort = 1;
        foreach ($defs as $slug => $def) {
            $attr = StoreAttribute::withTrashed()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $def['name'],
                    'description' => 'ویژگی نمایشی '.$def['name'],
                    'type' => $def['type'],
                    'is_active' => true,
                    'is_filterable' => true,
                    'show_on_product' => true,
                    'sort_order' => $sort++,
                ]
            );
            if ($attr->trashed()) {
                $attr->restore();
            }

            $valueModels = [];
            foreach ($def['values'] as $vi => $value) {
                $valueSlug = Str::slug($value);
                if ($valueSlug === '') {
                    $valueSlug = 'v-'.($vi + 1).'-'.substr(md5($value), 0, 6);
                }
                $valueModels[] = StoreAttributeValue::updateOrCreate(
                    [
                        'attribute_id' => $attr->id,
                        'slug' => $valueSlug,
                    ],
                    [
                        'value' => $value,
                        'sort_order' => $vi + 1,
                        'is_active' => true,
                    ]
                );
            }

            $categoryIds = collect($def['categories'])
                ->map(fn ($key) => $categories[$key]->id ?? null)
                ->filter()
                ->unique()
                ->values()
                ->all();
            $attr->categories()->sync($categoryIds);

            $out[$slug] = [
                'attribute' => $attr,
                'values' => $valueModels,
            ];
        }

        return $out;
    }

    private function seedShippingMethods(): void
    {
        $methods = [
            ['name' => 'پست پیشتاز', 'code' => 'store-demo-post', 'type' => 'post', 'base_price' => 45000],
            ['name' => 'پیک موتوری تهران', 'code' => 'store-demo-courier', 'type' => 'courier', 'base_price' => 80000],
            ['name' => 'تحویل حضوری', 'code' => 'store-demo-pickup', 'type' => 'pickup', 'base_price' => 0],
        ];

        foreach ($methods as $i => $row) {
            StoreShippingMethod::updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'base_price' => $row['base_price'],
                    'price_per_kg' => 0,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }

    private function seedProducts(array $brands, array $categories, array $attributes): void
    {
        $inventory = app(StoreInventoryService::class);

        $catalog = [
            [
                'slug' => 'store-demo-asus-tuf-f15',
                'sku' => 'ST-ASUS-TUF-F15',
                'name' => 'لپ‌تاپ ایسوس TUF Gaming F15',
                'brand' => 'store-demo-asus',
                'category' => 'store-demo-laptops-gaming',
                'price' => 48500000,
                'sale' => 45900000,
                'stock' => 12,
                'featured' => true,
                'attrs' => [
                    'store-demo-attr-ram' => '16GB',
                    'store-demo-attr-storage' => '512GB',
                    'store-demo-attr-cpu' => 'Core i7',
                    'store-demo-attr-screen' => '15.6 اینچ',
                    'store-demo-attr-color' => 'مشکی',
                    'store-demo-attr-warranty' => '۲۴ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-hp-pavilion-15',
                'sku' => 'ST-HP-PAV-15',
                'name' => 'لپ‌تاپ اچ‌پی Pavilion 15',
                'brand' => 'store-demo-hp',
                'category' => 'store-demo-laptops-office',
                'price' => 32800000,
                'sale' => null,
                'stock' => 18,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-ram' => '8GB',
                    'store-demo-attr-storage' => '512GB',
                    'store-demo-attr-cpu' => 'Core i5',
                    'store-demo-attr-screen' => '15.6 اینچ',
                    'store-demo-attr-color' => 'نقره‌ای',
                    'store-demo-attr-warranty' => '۱۸ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-lenovo-yoga-slim7',
                'sku' => 'ST-LEN-YOGA-S7',
                'name' => 'لپ‌تاپ لنوو Yoga Slim 7',
                'brand' => 'store-demo-lenovo',
                'category' => 'store-demo-laptops-ultrabook',
                'price' => 51200000,
                'sale' => 48900000,
                'stock' => 7,
                'featured' => true,
                'attrs' => [
                    'store-demo-attr-ram' => '16GB',
                    'store-demo-attr-storage' => '1TB',
                    'store-demo-attr-cpu' => 'Ryzen 7',
                    'store-demo-attr-screen' => '14 اینچ',
                    'store-demo-attr-color' => 'خاکستری',
                    'store-demo-attr-warranty' => '۲۴ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-dell-optiplex',
                'sku' => 'ST-DELL-OPTI',
                'name' => 'کیس دل OptiPlex آماده',
                'brand' => 'store-demo-dell',
                'category' => 'store-demo-desktops-tower',
                'price' => 27500000,
                'sale' => null,
                'stock' => 9,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-ram' => '16GB',
                    'store-demo-attr-storage' => '512GB',
                    'store-demo-attr-cpu' => 'Core i5',
                    'store-demo-attr-warranty' => '۳۶ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-samsung-980-1tb',
                'sku' => 'ST-SAM-980-1TB',
                'name' => 'SSD سامسونگ 980 NVMe 1TB',
                'brand' => 'store-demo-samsung',
                'category' => 'store-demo-storage-ssd',
                'price' => 4850000,
                'sale' => 4450000,
                'stock' => 40,
                'featured' => true,
                'attrs' => [
                    'store-demo-attr-storage' => '1TB',
                    'store-demo-attr-warranty' => '۳۶ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-wd-blue-2tb',
                'sku' => 'ST-WD-BLUE-2TB',
                'name' => 'هارد وسترن دیجیتال Blue 2TB',
                'brand' => 'store-demo-wd',
                'category' => 'store-demo-storage-hdd',
                'price' => 2950000,
                'sale' => null,
                'stock' => 25,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-storage' => '2TB',
                    'store-demo-attr-warranty' => '۲۴ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-kingston-16gb',
                'sku' => 'ST-KING-16GB',
                'name' => 'رم کینگزتون Fury 16GB DDR4',
                'brand' => 'store-demo-kingston',
                'category' => 'store-demo-storage-ram',
                'price' => 2150000,
                'sale' => 1980000,
                'stock' => 55,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-ram' => '16GB',
                    'store-demo-attr-warranty' => '۳۶ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-logitech-mx-keys',
                'sku' => 'ST-LOG-MXKEYS',
                'name' => 'کیبورد لاجی‌تک MX Keys',
                'brand' => 'store-demo-logitech',
                'category' => 'store-demo-peripherals-keyboard',
                'price' => 6850000,
                'sale' => null,
                'stock' => 22,
                'featured' => true,
                'attrs' => [
                    'store-demo-attr-color' => 'مشکی',
                    'store-demo-attr-warranty' => '۲۴ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-samsung-monitor-27',
                'sku' => 'ST-SAM-MON-27',
                'name' => 'مانیتور سامسونگ ۲۷ اینچ IPS',
                'brand' => 'store-demo-samsung',
                'category' => 'store-demo-peripherals-monitor',
                'price' => 11200000,
                'sale' => 10450000,
                'stock' => 14,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-screen' => '27 اینچ',
                    'store-demo-attr-color' => 'مشکی',
                    'store-demo-attr-warranty' => '۲۴ ماه',
                ],
            ],
            [
                'slug' => 'store-demo-hp-aio-24',
                'sku' => 'ST-HP-AIO-24',
                'name' => 'آل‌این‌وان اچ‌پی ۲۴ اینچ',
                'brand' => 'store-demo-hp',
                'category' => 'store-demo-desktops-allinone',
                'price' => 39800000,
                'sale' => null,
                'stock' => 5,
                'featured' => false,
                'attrs' => [
                    'store-demo-attr-ram' => '8GB',
                    'store-demo-attr-storage' => '512GB',
                    'store-demo-attr-cpu' => 'Core i5',
                    'store-demo-attr-warranty' => '۱۸ ماه',
                ],
            ],
        ];

        foreach ($catalog as $i => $item) {
            $brand = $brands[$item['brand']] ?? null;
            $category = $categories[$item['category']] ?? null;
            if (! $brand || ! $category) {
                continue;
            }

            $product = StoreProduct::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'brand_id' => $brand->id,
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'short_description' => 'محصول نمایشی فروشگاه سخت‌افزار — '.$item['name'],
                    'description' => '<p>این یک محصول نمونه برای تست فروشگاه مستقل <strong>store_*</strong> است.</p><p>'.$item['name'].' با مشخصات نمایشی و موجودی اولیه.</p>',
                    'regular_price' => $item['price'],
                    'sale_price' => $item['sale'],
                    'manage_stock' => true,
                    'stock_qty' => $item['stock'],
                    'stock_status' => StoreProduct::STOCK_IN,
                    'allow_backorder' => false,
                    'low_stock_threshold' => 3,
                    'publish_status' => StoreProduct::PUBLISH_PUBLISHED,
                    'show_in_shop' => true,
                    'is_featured' => $item['featured'],
                    'product_type' => StoreProduct::TYPE_SIMPLE,
                    'meta_title' => $item['name'],
                    'meta_description' => $item['name'].' — نمونه فروشگاه',
                    'sort_order' => $i + 1,
                ]
            );
            if ($product->trashed()) {
                $product->restore();
            }

            $product->categories()->sync([
                $category->id => ['is_primary' => true],
            ]);

            StoreProductAttributeValue::where('product_id', $product->id)->delete();
            $attrSort = 1;
            foreach ($item['attrs'] as $attrSlug => $valueLabel) {
                $pack = $attributes[$attrSlug] ?? null;
                if (! $pack) {
                    continue;
                }
                $value = collect($pack['values'])->first(fn ($v) => $v->value === $valueLabel);
                if (! $value) {
                    continue;
                }
                StoreProductAttributeValue::create([
                    'product_id' => $product->id,
                    'attribute_id' => $pack['attribute']->id,
                    'attribute_value_id' => $value->id,
                    'custom_value' => null,
                    'sort_order' => $attrSort++,
                    'show_on_product' => true,
                    'is_filterable' => true,
                ]);
            }

            $inventory->syncProductQty($product, (int) $item['stock'], null, 'seed demo store');
        }
    }
}
