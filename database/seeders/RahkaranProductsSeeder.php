<?php

namespace Database\Seeders;

use App\Models\Content\RahkaranLanding;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use App\Services\Content\RahkaranPageContent;
use Illuminate\Database\Seeder;

class RahkaranProductsSeeder extends Seeder
{
    public function run(): void
    {
        $category = ProductCategory::query()->updateOrCreate(
            ['slug' => 'rahkaran'],
            [
                'name' => 'راهکاران',
                'menu_title' => 'راهکاران',
                'description' => 'خانواده ERP سازمانی راهکاران همکاران سیستم — مدل ابری',
                'icon' => 'fas fa-building-columns',
                'is_active' => true,
                'sort_order' => 25,
                'meta_title' => 'راهکاران',
                'meta_description' => 'معرفی راهکاران ابری',
            ]
        );

        $cloud = Product::query()->firstOrCreate(
            ['slug' => 'rahkaran-cloud'],
            [
                'category_id' => $category->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'RAHK-CLOUD',
                'name' => 'راهکاران ابری',
                'name_en' => 'Rahkaran Cloud',
                'menu_title' => 'راهکاران ابری',
                'show_in_menu' => true,
                'short_description' => 'ERP سازمانی همکاران سیستم بر بستر ابر — مشاوره و استقرار',
                'description' => 'صفحه معرفی راهکاران ابری؛ بدون فروش آنلاین و ماشین‌حساب قیمت.',
                'base_price' => 0,
                'price_type' => Product::PRICE_INQUIRY,
                'calculator_type' => Product::CALCULATOR_INQUIRY,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
                'is_featured' => true,
                'sort_order' => 10,
                'cta_label' => 'درخواست مشاوره',
                'meta_title' => 'راهکاران ابری',
                'meta_description' => 'معرفی راهکاران ابری همکاران سیستم',
            ]
        );

        // On-Premise فعلاً در سایت عمومی نمایش داده نمی‌شود (نمایندگی نداریم).
        $onPrem = Product::query()->updateOrCreate(
            ['slug' => 'rahkaran-on-premise'],
            [
                'category_id' => $category->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'RAHK-ONPREM',
                'name' => 'راهکاران On-Premise',
                'name_en' => 'Rahkaran On-Premise',
                'menu_title' => 'راهکاران On-Premise',
                'show_in_menu' => false,
                'short_description' => 'استقرار ERP راهکاران روی زیرساخت سازمان — مشاوره و پیاده‌سازی',
                'description' => 'صفحه معرفی راهکاران On-Premise؛ بدون فروش آنلاین و ماشین‌حساب قیمت.',
                'base_price' => 0,
                'price_type' => Product::PRICE_INQUIRY,
                'calculator_type' => Product::CALCULATOR_INQUIRY,
                'is_active' => false,
                'publish_status' => Product::PUBLISH_DRAFT,
                'is_featured' => false,
                'sort_order' => 20,
                'cta_label' => 'درخواست مشاوره',
                'meta_title' => 'راهکاران On-Premise',
                'meta_description' => 'معرفی راهکاران On-Premise همکاران سیستم',
            ]
        );

        /** @var RahkaranPageContent $content */
        $content = app(RahkaranPageContent::class);

        foreach ([
            'cloud' => $cloud,
            'on-premise' => $onPrem,
        ] as $variant => $product) {
            RahkaranLanding::query()->firstOrCreate(
                ['variant' => $variant],
                [
                    'product_id' => $product->id,
                    'content' => $content->defaults($variant),
                ]
            );
        }

        $content->flushCache();
    }
}
