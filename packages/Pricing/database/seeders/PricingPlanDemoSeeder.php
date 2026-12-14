<?php

namespace Packages\Pricing\Database\Seeders;

use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPackage;
use Packages\Pricing\Models\PricingPlan;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Database\Seeder;

/**
 * Creates the verified Sepidar price calculator data.
 *
 * Source: https://www.sepidarsystem.com/sepidar-price/
 * Run with: php artisan db:seed --class="Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder"
 */
class PricingPlanDemoSeeder extends Seeder
{
    public function run(): void
    {
        $taxRate = TaxRate::updateOrCreate(
            ['name' => 'مالیات بر ارزش افزوده ۱۰٪'],
            [
                'rate' => 10,
                'effective_from' => today()->toDateString(),
                'is_active' => true,
            ]
        );

        $product = $this->ensureSepidarProduct();

        if (str_contains($product->name, '(نمونه)') || str_contains((string) $product->short_description, 'نمایشی')) {
            $product->update([
                'name' => 'نرم‌افزار حسابداری سپیدار',
                'short_description' => 'قیمت سیستم‌های نرم‌افزار حسابداری سپیدار را مشاهده کنید و سیستم‌ها و زیرسیستم‌های مورد نیاز خود را انتخاب کنید.',
            ]);
        }

        // Replace the earlier placeholder demo plans for this product.
        PricingPlan::whereIn('slug', ['sepidar-bazargami', 'sepidar-tolidi'])
            ->get()
            ->each(fn (PricingPlan $demoPlan) => $demoPlan->delete());

        $plan = PricingPlan::updateOrCreate(
            ['slug' => 'sepidar-price-calculator'],
            [
                'product_id' => $product->id,
                'tax_rate_id' => $taxRate->id,
                'name' => 'نرم‌افزار حسابداری سپیدار',
                'description' => null,
                'currency' => 'ریال',
                'badge' => null,
                'base_price' => 0,
                'discount_percent' => 20,
                'promo_is_active' => false,
                'promo_label' => '20% تخفیف بیشتر پروموشن (غیر از سیستم‌های تردد)',
                'concurrent_discount_percent' => 0,
                'concurrent_discount_amount' => 260000000,
                'concurrent_discount_label' => 'تخفیف خرید همزمان سیستم پخش گرم و سرد',
                'concurrent_trigger_module_ids' => [],
                'user_count' => 0,
                'company_count' => 0,
                'is_active' => true,
                'is_featured' => true,
                'sort_order' => 1,
            ]
        );

        $moduleDefinitions = [
            '18_1' => ['سیستم حسابداری', 'system', 340000000, true, []],
            '18_2' => ['سیستم دارایی ثابت', 'system', 550000000, false, []],
            '18_3' => ['سیستم دریافت و پرداخت', 'system', 550000000, false, []],
            '18_4' => ['سیستم تامین کنندگان و انبار تولیدی', 'system', 700000000, false, []],
            '18_5' => ['سیستم حقوق و دستمزد', 'system', 650000000, false, []],
            '18_6' => ['سیستم مشتریان و فروش', 'system', 700000000, false, [['18_3'], ['18_4', '18_7']]],
            '18_7' => ['سیستم تامین کنندگان و انبار بازرگانی', 'system', 650000000, false, []],
            '18_8' => ['سیستم فروش خدماتی', 'system', 670000000, false, [['18_3']]],
            '18_9' => ['حسابداری پیمانکاری', 'system', 800000000, false, []],
            '18_11' => ['سیستم تولید', 'system', 700000000, false, [['18_4']]],
            '18_12' => ['سیستم سفارش گیری', 'system', 800000000, false, [['18_3'], ['18_4', '18_7'], ['18_6'], ['19_2']]],
            '18_13' => ['سیستم پخش سرد', 'system', 1300000000, false, [['18_12'], ['19_2']]],
            '18_14' => ['سیستم پخش گرم', 'system', 1300000000, false, [['19_2']]],
            '18_15' => ['سیستم سفارشات و خرید خارجی', 'system', 850000000, false, [['18_4', '18_7']]],
            '18_16' => ['سیستم سامانه مؤدیان', 'system', 340000000, false, [['18_6', '18_8', '18_9']]],
            '18_17' => ['سیستم تدارکات و خرید داخلی', 'system', 430000000, false, [['18_2', '18_4', '18_7', '18_8']]],
            '19_1' => ['زیر سیستم ارزی', 'subsystem', 320000000, false, []],
            '19_2' => ['فروش پیشرفته', 'subsystem', 400000000, false, [['18_6', '18_8']]],
            '19_3' => ['زیر سیستم توزین', 'subsystem', 200000000, false, [['18_4', '18_7']]],
            '19_4' => ['زیر سیستم دو زبانه', 'subsystem', 400000000, false, []],
            '19_5' => ['مدیریت پیام', 'subsystem', 90000000, false, []],
            '19_6' => ['زیر سیستم ردیابی', 'subsystem', 150000000, false, [['18_4', '18_7']]],
            '19_7' => ['زیر سیستم دو واحدی', 'subsystem', 200000000, false, [['18_4', '18_7']]],
            '19_8' => ['تبدیل انبار بازرگانی به تولیدی', 'subsystem', 180000000, false, [['18_7']]],
            '19_9' => ['زیر سیستم موبایل و تبلت سفارش گیری', 'subsystem', 400000000, false, [['18_12']]],
            '19_11' => ['وب سرویس فروشگاه اینترنتی', 'subsystem', 700000000, false, [['18_6', '18_8']]],
            '19_12' => ['زیر سیستم مدیریت تنخواه گردان', 'subsystem', 150000000, false, [['18_3']]],
            '19_13' => ['زیر سیستم گزارش‌های مدیریتی', 'subsystem', 220000000, false, [['18_3', '18_4', '18_6', '18_7']]],
            '19_14' => ['تبدیل فروش خدماتی به مشتریان و فروش', 'subsystem', 130000000, false, [['18_3'], ['18_4', '18_7']]],
            '19_15' => ['تولید چند مرحله‌ای و برنامه‌ریزی تولید', 'subsystem', 400000000, false, [['18_11']]],
        ];

        $modulesByCode = [];
        $sortOrder = 0;

        foreach ($moduleDefinitions as $code => [$name, $category, $price, $isRequired, $prerequisiteGroups]) {
            $sortOrder++;

            $module = PricingModule::updateOrCreate(
                ['pricing_plan_id' => $plan->id, 'code' => $code],
                [
                    'name' => $name,
                    'description' => null,
                    'category' => $category,
                    'price' => $price,
                    'is_required' => $isRequired,
                    'prerequisite_ids' => [],
                    'is_default_selected' => false,
                    'is_promo_excluded' => false,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]
            );

            $modulesByCode[$code] = $module;
        }

        foreach ($moduleDefinitions as $code => [, , , , $prerequisiteGroups]) {
            $groups = [];

            foreach ($prerequisiteGroups as $group) {
                $ids = [];

                foreach ($group as $prerequisiteCode) {
                    if (isset($modulesByCode[$prerequisiteCode])) {
                        $ids[] = (int) $modulesByCode[$prerequisiteCode]->id;
                    }
                }

                if ($ids !== []) {
                    $groups[] = $ids;
                }
            }

            $modulesByCode[$code]->update(['prerequisite_ids' => $groups]);
        }

        // Reference behavior: with service sales selected, production and
        // trade inventory systems are disabled (existing selections remain).
        foreach (['18_4', '18_7'] as $code) {
            if (isset($modulesByCode[$code], $modulesByCode['18_8'])) {
                $modulesByCode[$code]->update([
                    'disabled_by_module_ids' => [(int) $modulesByCode['18_8']->id],
                ]);
            }
        }

        $plan->update([
            'concurrent_trigger_module_ids' => [
                (int) $modulesByCode['18_13']->id,
                (int) $modulesByCode['18_14']->id,
            ],
        ]);

        $packageDefinitions = [
            'نرم افزار حسابداری بازرگانی' => ['18_1', '18_3', '18_5', '18_6', '18_7'],
            'نرم افزار حسابداری تولیدی' => ['18_1', '18_3', '18_4', '18_5', '18_6', '18_11'],
            'نرم افزار حسابداری خدماتی' => ['18_1', '18_3', '18_5', '18_8'],
            'نرم افزار حسابداری پیمانکاری' => ['18_1', '18_3', '18_5', '18_9'],
            'نرم افزار پخش مویرگی' => ['18_1', '18_3', '18_5', '18_6', '18_7', '18_14', '19_2'],
        ];

        $packageSortOrder = 0;

        foreach ($packageDefinitions as $packageName => $moduleCodes) {
            $packageSortOrder++;

            $package = PricingPackage::updateOrCreate(
                ['pricing_plan_id' => $plan->id, 'name' => $packageName],
                ['is_active' => true, 'sort_order' => $packageSortOrder]
            );

            $moduleIds = [];

            foreach ($moduleCodes as $moduleCode) {
                if (isset($modulesByCode[$moduleCode])) {
                    $moduleIds[] = (int) $modulesByCode[$moduleCode]->id;
                }
            }

            $package->modules()->sync($moduleIds);
        }

        $optionDefinitions = [
            [
                'name' => 'تعداد قفل مشاهده',
                'description' => null,
                'type' => PricingOption::TYPE_FIXED,
                'required_module_code' => null,
                'unit_label' => 'قفل',
                'unit_price' => 200000000,
                'min_quantity' => 0,
                'max_quantity' => 10,
                'default_quantity' => 0,
                'sort_order' => 1,
            ],
            [
                'name' => 'تعداد کاربر',
                'description' => null,
                'type' => PricingOption::TYPE_FIXED,
                'required_module_code' => null,
                'unit_label' => 'کاربر',
                'unit_price' => 200000000,
                'min_quantity' => 0,
                'max_quantity' => 11,
                'default_quantity' => 0,
                'sort_order' => 2,
            ],
            [
                'name' => 'چند شرکت همزمان',
                'description' => null,
                'type' => PricingOption::TYPE_SYSTEM_SUM_MULTIPLIER,
                'required_module_code' => null,
                'unit_label' => 'شرکت',
                'unit_price' => 0,
                'min_quantity' => 0,
                'max_quantity' => 8,
                'default_quantity' => 0,
                'sort_order' => 3,
            ],
            [
                'name' => 'تعداد کاربر اضافه موبایل و تبلت سفارش گیری',
                'description' => null,
                'type' => PricingOption::TYPE_FIXED,
                'required_module_code' => '19_9',
                'unit_label' => 'کاربر',
                'unit_price' => 100000000,
                'min_quantity' => 0,
                'max_quantity' => 20,
                'default_quantity' => 0,
                'sort_order' => 4,
            ],
        ];

        foreach ($optionDefinitions as $definition) {
            $requiredModuleId = $definition['required_module_code']
                ? $modulesByCode[$definition['required_module_code']]->id
                : null;

            PricingOption::updateOrCreate(
                ['pricing_plan_id' => $plan->id, 'name' => $definition['name']],
                [
                    'description' => $definition['description'],
                    'type' => $definition['type'],
                    'required_module_id' => $requiredModuleId,
                    'unit_label' => $definition['unit_label'],
                    'unit_price' => $definition['unit_price'],
                    'min_quantity' => $definition['min_quantity'],
                    'max_quantity' => $definition['max_quantity'],
                    'default_quantity' => $definition['default_quantity'],
                    'is_active' => true,
                    'sort_order' => $definition['sort_order'],
                ]
            );
        }

        $this->command?->info('طرح قیمت‌گذاری سپیدار با داده‌های مرجع ایجاد/بروزرسانی شد.');
    }

    /**
     * محصول و دسته واقعی سپیدار را می‌سازد. به محصول نمونه یا اولین نرم‌افزار موجود وصل نمی‌شود.
     */
    private function ensureSepidarProduct(): Product
    {
        $category = ProductCategory::query()->firstOrCreate(
            ['slug' => 'sepidar'],
            [
                'name' => 'نرم‌افزار حسابداری سپیدار',
                'menu_title' => 'سپیدار',
                'description' => 'نرم‌افزار حسابداری سپیدار همکاران سیستم',
                'icon' => 'fas fa-calculator',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        if ($category->menu_title !== 'سپیدار' || ! $category->is_active) {
            $category->update([
                'menu_title' => 'سپیدار',
                'is_active' => true,
            ]);
        }

        $product = Product::query()->firstOrCreate(
            ['slug' => 'sepidar-erp-system-demo'],
            [
                'category_id' => $category->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'SPD-ERP',
                'name' => 'نرم‌افزار حسابداری سپیدار',
                'menu_title' => 'سپیدار',
                'show_in_menu' => true,
                'short_description' => 'قیمت سیستم‌های نرم‌افزار حسابداری سپیدار را مشاهده کنید و سیستم‌ها و زیرسیستم‌های مورد نیاز خود را انتخاب کنید.',
                'description' => 'ماشین‌حساب قیمت نرم‌افزار حسابداری سپیدار همکاران سیستم.',
                'base_price' => 0,
                'price_type' => Product::PRICE_FROM,
                'calculator_type' => Product::CALCULATOR_MODULE,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
                'is_featured' => true,
                'sort_order' => 1,
                'cta_label' => 'محاسبه قیمت',
            ]
        );

        if ($product->category_id === null) {
            $product->update(['category_id' => $category->id]);
        }

        return $product;
    }
}
