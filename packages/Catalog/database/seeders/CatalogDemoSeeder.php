<?php

namespace Packages\Catalog\Database\Seeders;

use Packages\Catalog\Models\Discount;
use Packages\Catalog\Models\PriceList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\ProductDependencyRule;
use Packages\Catalog\Models\ProductPackage;
use Packages\Catalog\Models\ProductPrice;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // ------------------------------------------------------------------
            // داده‌های نمایشی (demonstration data) — فقط برای توسعه و نمایش،
            // قیمتهای تجاری واقعی نیستند و نباید در-production استفاده شوند.
            // ------------------------------------------------------------------

            $sepidar = ProductCategory::create([
                'name' => 'نرم‌افزارهای حسابداری سپیدار (نمونه)',
                'slug' => 'sepidar-accounting-demo',
                'description' => 'دسته‌بندی نمایشی برای نرم‌افزارهای حسابداری Sepidar',
                'is_active' => true,
                'sort_order' => 1,
            ]);

            $dasht = ProductCategory::create([
                'name' => 'نرم‌افزار حسابداری دشت (نمونه)',
                'slug' => 'dasht-retail-demo',
                'description' => 'دسته‌بندی نمایشی برای نرم‌افزار حسابداری دشت',
                'is_active' => true,
                'sort_order' => 2,
            ]);

            $cloud = ProductCategory::create([
                'name' => 'خدمت‌های ابری سپیدار (نمونه)',
                'slug' => 'sepidar-cloud-demo',
                'description' => 'دسته‌بندی نمایشی برای خدمات ابری',
                'is_active' => true,
                'sort_order' => 3,
            ]);

            $services = ProductCategory::create([
                'name' => 'خدمت‌های حسابداری و مشاوره (نمونه)',
                'slug' => 'accounting-services-demo',
                'description' => 'دسته‌بندی نمایشی برای خدمات حسابداری و مشاوره',
                'is_active' => true,
                'sort_order' => 4,
            ]);

            $erp = Product::create([
                'category_id' => $sepidar->id,
                'type' => Product::TYPE_SYSTEM,
                'sku' => 'SPD-ERP-DEMO',
                'name' => 'سیستم حسابداری سازمانی سپیدار (نمونه)',
                'slug' => 'sepidar-erp-system-demo',
                'short_description' => 'سامانه حسابداری سازمانی — نمایشی',
                'description' => 'سیستم حسابداری سازمانی سپیدار — داده‌های نمایشی',
                'base_price' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]);

            $payroll = Product::create([
                'category_id' => $sepidar->id,
                'type' => Product::TYPE_SUBSYSTEM,
                'sku' => 'SPD-PAYROLL-DEMO',
                'name' => 'زیرسیستم مراقبت و حقوق (نمونه)',
                'slug' => 'sepidar-payroll-subsystem-demo',
                'short_description' => 'ماژول مراقبت و حقوق — نمایشی',
                'base_price' => 0,
                'is_active' => true,
                'sort_order' => 2,
            ]);

            $eInvoice = Product::create([
                'category_id' => $sepidar->id,
                'type' => Product::TYPE_OPTIONAL_FEATURE,
                'sku' => 'SPD-EINV-DEMO',
                'name' => 'فاکتورهای الکترونیکی (نمونه)',
                'slug' => 'sepidar-einvoice-feature-demo',
                'short_description' => 'ماژول فاکتور الکترونیکی — نمایشی',
                'base_price' => 0,
                'is_active' => true,
                'sort_order' => 3,
            ]);

            $dashtPos = Product::create([
                'category_id' => $dasht->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'DHT-POS-DEMO',
                'name' => 'برنامه فروشگاهی دشت (نمونه)',
                'slug' => 'dasht-pos-demo',
                'short_description' => 'نرم‌افزار فروشگاهی دشت — نمایشی',
                'base_price' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]);

            $consulting = Product::create([
                'category_id' => $services->id,
                'type' => Product::TYPE_ADDITIONAL_SERVICE,
                'sku' => 'ACS-CONSULT-DEMO',
                'name' => 'مشاوره کاربردی سامانه (نمونه)',
                'slug' => 'accounting-consulting-demo',
                'short_description' => 'خدمات مشاوره — نمایشی',
                'base_price' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]);

            // وابستگی نمایشی: زیرسیستم حقوق نیازمند سیستم اصلی است
            ProductDependencyRule::create([
                'source_product_id' => $payroll->id,
                'relation_type' => ProductDependencyRule::REL_REQUIRES,
                'target_product_id' => $erp->id,
                'description' => 'نمونه: انتخاب زیرسیستم حقوق نیازمند انتخاب سیستم اصلی سپیدار است.',
                'is_active' => true,
            ]);

            // پکیج نمایشی
            $starter = ProductPackage::create([
                'name' => 'پکیج مبتدی نمایشی',
                'slug' => 'starter-pack-demo',
                'description' => 'پکیج نمایشی شامل سیستم + ماژول فاکتور',
                'price' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]);

            \Packages\Catalog\Models\PackageItem::create([
                'package_id' => $starter->id,
                'product_id' => $erp->id,
                'quantity' => 1,
                'is_required' => true,
            ]);

            \Packages\Catalog\Models\PackageItem::create([
                'package_id' => $starter->id,
                'product_id' => $eInvoice->id,
                'quantity' => 1,
                'is_required' => false,
            ]);

            // فهرست قیمت نمایشی
            $priceList = PriceList::create([
                'name' => 'نرخ پایه نمایشی ۱۴۰۵',
                'slug' => 'base-prices-1405-demo',
                'description' => 'فهرست قیمت کاملاً نمایشی — قیمت‌های تجاری واقعی نیست',
                'is_default' => true,
                'is_active' => true,
            ]);

            foreach ([$erp, $payroll, $eInvoice, $dashtPos, $consulting] as $product) {
                ProductPrice::create([
                    'price_list_id' => $priceList->id,
                    'product_id' => $product->id,
                    'amount' => 0,
                    'effective_from' => now()->startOfYear(),
                    'effective_to' => null,
                    'created_by' => 1,
                ]);
            }

            // نرخ مالیات نمایشی
            TaxRate::create([
                'name' => 'مقدار گمرک/مالیات نمایشی',
                'rate' => 9,
                'is_active' => true,
                'effective_from' => now()->startOfYear(),
            ]);

            // تخفیف نمایشی
            Discount::create([
                'code' => 'DEMO10',
                'type' => 'percentage',
                'value' => 10,
                'min_order_amount' => 0,
                'max_discount_amount' => null,
                'usage_limit' => null,
                'effective_from' => now()->startOfYear(),
                'effective_to' => now()->endOfYear(),
                'requires_authorization' => false,
                'is_active' => true,
                'created_by' => 1,
            ]);
        });
    }
}
