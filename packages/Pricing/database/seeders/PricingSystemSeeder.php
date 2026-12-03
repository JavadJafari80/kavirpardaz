<?php

namespace Packages\Pricing\Database\Seeders;

use Packages\Pricing\Models\PricingAnswerAction;
use Packages\Pricing\Models\PricingModule;
use Packages\Pricing\Models\PricingOption;
use Packages\Pricing\Models\PricingPeriod;
use Packages\Pricing\Models\PricingPlan;
use Packages\Pricing\Models\PricingQuestion;
use Packages\Pricing\Models\PricingQuestionOption;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\TaxRate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the verified Dasht and Sepidar Cloud calculator data on top of the
 * general pricing engine.
 *
 * Price sources (verified from the official company pages):
 *  - Dasht: https://www.sepidarsystem.com/dasht-price/  (Rial, one-time)
 *  - Sepidar Cloud: https://www.sepidarsystem.com/products/sepidar-cloud/#pricing (Toman, monthly)
 *
 * Run with: php artisan db:seed --class="Packages\Pricing\Database\Seeders\PricingSystemSeeder"
 */
class PricingSystemSeeder extends Seeder
{
    /** Monthly prices of the cloud systems in Toman (official bundle builder data). */
    private const CLOUD_SYSTEMS = [
        'accounting' => ['حسابداری', 1000000, 'پایه همه سیستم‌ها؛ همیشه در انتخاب شماست'],
        'cash' => ['دریافت و پرداخت', 2000000, 'صندوق، بانک و چک'],
        'trade' => ['انبار بازرگانی', 2200000, 'جایگزین انبار تولیدی'],
        'production' => ['انبار تولیدی', 2700000, 'جایگزین انبار بازرگانی'],
        'service' => ['فروش خدمت', 2300000, 'بدون انبار و فروش کالا'],
        'goods' => ['فروش کالا و خدمت', 2900000, 'نیازمند دریافت و پرداخت و یک انبار'],
        'tax' => ['سامانه مؤدیان', 1300000, 'صدور صورتحساب الکترونیکی'],
        'payroll' => ['حقوق و دستمزد', 2200000, 'قابل افزودن به همه بسته‌ها'],
    ];

    /** Dasht versions and their levels with one-time Rial prices (official form data). */
    private const DASHT_VERSIONS = [
        'dasht-omoomi' => ['دشت عمومی', ['پایه' => 80000000, 'استاندارد' => 180000000, 'پیشرفته' => 260000000]],
        'dasht-pooshak-kaif-kafsh' => ['دشت پوشاک، کیف و کفش', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-arayeshi-behdashti' => ['دشت لوازم آرایشی و بهداشتی', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-supermarket' => ['دشت سوپرمارکت', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-lovazem-yadaki' => ['دشت لوازم یدکی', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-abzar-yeragh' => ['دشت ابزار و یراق', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-ghanadi-ajil' => ['دشت قنادی، آجیل و خشکبار', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
        'dasht-computer-mobile' => ['دشت کامپیوتر، موبایل و ماشین‌های اداری', ['استاندارد' => 220000000, 'پیشرفته' => 280000000]],
        'dasht-lovazem-khanegi' => ['دشت لوازم خانگی', ['استاندارد' => 220000000, 'پیشرفته' => 280000000]],
        'dasht-lovazem-tahrir' => ['دشت لوازم تحریر', ['استاندارد' => 200000000, 'پیشرفته' => 280000000]],
    ];

    /** Subsystem prices of Dasht in Rial; availability rules per level. */
    private const DASHT_SUBSYSTEMS = [
        'sms' => ['ارسال و دریافت پیامک', 50000000, ['hidden_in_specialized_advanced' => true, 'hidden_in_base' => false]],
        'webservice' => ['وب‌سرویس فروشگاه اینترنتی', 400000000, ['hidden_in_specialized_advanced' => false, 'hidden_in_base' => true]],
        'advanced-accounting' => ['حسابداری پیشرفته فروشگاهی', 250000000, ['hidden_in_specialized_advanced' => false, 'hidden_in_base' => true]],
        'moadian' => ['ارتباط با سامانه مؤدیان', 100000000, ['hidden_in_specialized_advanced' => false, 'hidden_in_base' => true]],
    ];

    private const INSTALL_MODULE_PRICE = 30000000;

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedDasht();
            $this->seedCloud();
            $this->markExistingProducts();
        });
    }

    private function markExistingProducts(): void
    {
        // The legacy Sepidar calculator stays the default (module calculator).
        Product::query()->whereNull('calculator_type')->update(['calculator_type' => Product::CALCULATOR_MODULE]);
        Product::query()->where('calculator_type', '')->update(['calculator_type' => Product::CALCULATOR_MODULE]);

        // Mega menu group titles come from product categories.
        ProductCategory::query()->where('slug', 'sepidar-accounting-demo')
            ->update(['menu_title' => 'سپیدار']);
    }

    // ------------------------------------------------------------------
    // Dasht
    // ------------------------------------------------------------------

    private function seedDasht(): void
    {
        $taxRate = $this->taxRate();
        $category = ProductCategory::firstOrCreate(
            ['slug' => 'dasht-store-software'],
            [
                'name' => 'نرم‌افزار فروشگاهی دشت',
                'menu_title' => 'دشت',
                'description' => 'نسخه‌های تخصصی نرم‌افزار فروشگاهی دشت برای حوزه‌های مختلف کسب‌وکار',
                'icon' => 'fas fa-store',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );
        $dashtVersionOrder = 10;

        $specializedSlugs = [];
        $installModuleIds = [];

        foreach (self::DASHT_VERSIONS as $slug => [$name, $levels]) {
            $isGeneral = str_contains($slug, 'omoomi');
            $isSpecialized = ! $isGeneral;

            if ($isSpecialized) {
                $specializedSlugs[] = $slug;
            }

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'type' => Product::TYPE_SOFTWARE,
                    'name' => $name,
                    'menu_title' => $name,
                    'show_in_menu' => true,
                    'calculator_type' => Product::CALCULATOR_DASHT,
                    'short_description' => 'نسخه '.str_replace('دشت ', '', $name).' نرم‌افزار فروشگاهی دشت',
                    'description' => 'نرم‌افزار فروشگاهی دشت با پشتیبانی از فروشگاهی مدرن، صندوق فروشگاهی، دفتر حساب و امکانات تکمیلی.',
                    'base_price' => 0,
                    'price_type' => 'fixed',
                    'is_active' => true,
                    'sort_order' => $dashtVersionOrder++,
                ]
            );

            foreach ($levels as $level => $price) {
                $planSlug = $slug.'-'.$this->slugify($level);
                $plan = PricingPlan::firstOrCreate(
                    ['slug' => $planSlug],
                    [
                        'product_id' => $product->id,
                        'tax_rate_id' => $taxRate->id,
                        'name' => $name.' - '.$level,
                        'level' => $level,
                        'type' => PricingPlan::TYPE_STANDARD,
                        'description' => 'نسخه '.$name.' در سطح '.$level,
                        'currency' => 'ریال',
                        'base_price' => $price,
                        'is_active' => true,
                        'sort_order' => $this->levelOrder($level),
                    ]
                );

                $this->seedDashtPlanModules($plan, $level, $isGeneral, $isSpecialized, $installModuleIds);
                $this->seedDashtPlanOptions($plan, $isGeneral, $level, $installModuleIds[$planSlug] ?? null);
            }
        }
    }

    private function seedDashtPlanModules(PricingPlan $plan, string $level, bool $isGeneral, bool $isSpecialized, array &$installModuleIds): void
    {
        $sort = 1;

        foreach (self::DASHT_SUBSYSTEMS as $code => [$name, $price, $rules]) {
            $hiddenInBase = $level === 'پایه' && $rules['hidden_in_base'];
            $hiddenInAdvanced = $isSpecialized && $level === 'پیشرفته' && $rules['hidden_in_specialized_advanced'];

            if ($hiddenInBase || $hiddenInAdvanced) {
                // Subsystem is not purchasable on this version/level at all,
                // exactly like the official calculator's conditional logic.
                continue;
            }

            PricingModule::firstOrCreate(
                ['pricing_plan_id' => $plan->id, 'code' => $code],
                [
                    'name' => $name,
                    'description' => null,
                    'category' => PricingPlan::CATEGORY_SUBSYSTEM,
                    'price' => $price,
                    'billing_mode' => PricingPlan::BILLING_ONE_TIME,
                    'is_required' => false,
                    'is_default_selected' => false,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
        }

        $install = PricingModule::firstOrCreate(
            ['pricing_plan_id' => $plan->id, 'code' => 'install-training'],
            [
                'name' => 'نصب و آموزش اولیه استقرار روی ۱ کامپیوتر',
                'description' => 'نصب و آموزش اولیه استقرار (تعریف انبار، کالا، طرف حساب و بانک و نحوه ثبت و ویرایش فاکتور) حداکثر در ۱ ساعت.',
                'category' => PricingPlan::CATEGORY_ADDON,
                'price' => self::INSTALL_MODULE_PRICE,
                'billing_mode' => PricingPlan::BILLING_ONE_TIME,
                'is_required' => false,
                'is_default_selected' => false,
                'is_active' => true,
                'sort_order' => 90,
            ]
        );

        $installModuleIds[$plan->slug] = $install->id;
    }

    private function seedDashtPlanOptions(PricingPlan $plan, bool $isGeneral, string $level, ?int $installModuleId): void
    {
        $sort = 1;

        // Extra POS terminals are not offered on the base level of the
        // general version (the official calculator disables them there).
        if (! ($isGeneral && $level === 'پایه')) {
            PricingOption::firstOrCreate(
                ['pricing_plan_id' => $plan->id, 'name' => 'افزایش تعداد صندوق فروشگاهی'],
                [
                    'description' => 'به صورت پیش‌فرض روی ۱ صندوق فروشگاهی نصب می‌شود؛ اگر به نصب روی صندوق‌های بیشتری نیاز دارید این مورد را انتخاب کنید.',
                    'type' => PricingOption::TYPE_FIXED,
                    'unit_label' => 'صندوق',
                    'unit_price' => 100000000,
                    'billing_mode' => PricingPlan::BILLING_ONE_TIME,
                    'min_quantity' => 0,
                    'max_quantity' => 11,
                    'default_quantity' => 0,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]
            );
        }

        PricingOption::firstOrCreate(
            ['pricing_plan_id' => $plan->id, 'name' => 'افزایش تعداد دفتر حساب فروشگاه'],
            [
                'description' => 'به صورت پیش‌فرض امکان تعریف ۲ دفتر حساب برای فروشگاه وجود دارد؛ برای تعریف دفتر حساب بیشتر این مورد را انتخاب کنید.',
                'type' => PricingOption::TYPE_FIXED,
                'unit_label' => 'دفتر حساب',
                'unit_price' => 250000000,
                'billing_mode' => PricingPlan::BILLING_ONE_TIME,
                'min_quantity' => 0,
                'max_quantity' => 8,
                'default_quantity' => 0,
                'is_active' => true,
                'sort_order' => $sort++,
            ]
        );

        if ($installModuleId) {
            PricingOption::firstOrCreate(
                ['pricing_plan_id' => $plan->id, 'name' => 'افزایش تعداد نصب روی کامپیوتر داخل شبکه'],
                [
                    'description' => 'برای افزایش تعداد نصب روی کامپیوترهای داخل شبکه؛ ابتدا خدمات نصب و آموزش را انتخاب کنید.',
                    'type' => PricingOption::TYPE_FIXED,
                    'unit_label' => 'نصب',
                    'unit_price' => 6000000,
                    'billing_mode' => PricingPlan::BILLING_ONE_TIME,
                    'min_quantity' => 0,
                    'max_quantity' => 10,
                    'default_quantity' => 0,
                    'is_active' => true,
                    'sort_order' => $sort++,
                    'required_module_id' => $installModuleId,
                ]
            );
        }
    }

    // ------------------------------------------------------------------
    // Sepidar Cloud
    // ------------------------------------------------------------------

    private function seedCloud(): void
    {
        $category = ProductCategory::firstOrCreate(
            ['slug' => 'sepidar-cloud-product'],
            [
                'name' => 'سپیدار ابری',
                'menu_title' => 'سپیدار ابری',
                'description' => 'نرم‌افزار حسابداری ابری سپیدار با اشتراک ۶ یا ۱۲ ماهه',
                'icon' => 'fas fa-cloud',
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        $product = Product::firstOrCreate(
            ['slug' => 'sepidar-cloud'],
            [
                'category_id' => $category->id,
                'type' => Product::TYPE_SOFTWARE,
                'name' => 'سپیدار ابری',
                'menu_title' => 'سپیدار ابری',
                'show_in_menu' => true,
                'calculator_type' => Product::CALCULATOR_CLOUD,
                'short_description' => 'نرم‌افزار حسابداری ابری سپیدار؛ اشتراک ۶ یا ۱۲ ماهه، با اشتراک ۱۲ ماهه دو ماه رایگان.',
                'description' => 'سپیدار ابری؛ حسابداری یکپارچه تحت وب با داشبورد مدیریتی و دستیار هوشمند. بدون نیاز به نصب و سرور.',
                'base_price' => 0,
                'price_type' => 'fixed',
                'is_active' => true,
                'sort_order' => 5,
            ]
        );

        $readyPlans = [
            'cloud-khadamati' => ['پلن خدماتی', 'برای فروش خدمت، بدون انبار', ['accounting', 'cash', 'service', 'tax'], 1, true],
            'cloud-bazargani' => ['پلن بازرگانی', 'برای خرید و فروش کالا با انبار', ['accounting', 'cash', 'trade', 'goods', 'tax'], 2, true],
            'cloud-tolidi' => ['پلن تولیدی', 'برای فروش کالا با انبار تولیدی', ['accounting', 'cash', 'production', 'goods', 'tax'], 3, false],
        ];

        foreach ($readyPlans as $slug => [$name, $description, $systemCodes, $sort, $featured]) {
            $plan = PricingPlan::firstOrCreate(
                ['slug' => $slug],
                [
                    'product_id' => $product->id,
                    'tax_rate_id' => null,
                    'name' => $name,
                    'type' => PricingPlan::TYPE_STANDARD,
                    'description' => $description,
                    'currency' => 'تومان',
                    'base_price' => 0,
                    'user_count' => 1,
                    'is_active' => true,
                    'is_featured' => $featured,
                    'sort_order' => $sort,
                ]
            );

            // Ready-plan systems are locked (required) exactly like the official plans.
            $this->attachCloudModules($plan, $systemCodes, true);

            // The payroll addon is offered as an optional extra on every ready plan.
            PricingModule::firstOrCreate(
                ['pricing_plan_id' => $plan->id, 'code' => 'payroll'],
                [
                    'name' => self::CLOUD_SYSTEMS['payroll'][0],
                    'description' => self::CLOUD_SYSTEMS['payroll'][2],
                    'category' => PricingPlan::CATEGORY_ADDON,
                    'price' => self::CLOUD_SYSTEMS['payroll'][1],
                    'billing_mode' => PricingPlan::BILLING_MONTHLY,
                    'is_required' => false,
                    'is_default_selected' => false,
                    'is_active' => true,
                    'sort_order' => 90,
                ]
            );

            $this->seedCloudPeriods($plan);
        }

        $bundlePlan = PricingPlan::firstOrCreate(
            ['slug' => 'cloud-custom-bundle'],
            [
                'product_id' => $product->id,
                'tax_rate_id' => null,
                'name' => 'بسته اختصاصی سپیدار ابری',
                'badge' => 'اختصاصی',
                'type' => PricingPlan::TYPE_CUSTOM_BUNDLE,
                'description' => 'با چند سؤال کوتاه بسته خود را بسازید؛ سیستم‌های لازم خودکار انتخاب می‌شوند و قیمت همان‌جا به‌روز می‌شود.',
                'currency' => 'تومان',
                'base_price' => 0,
                'user_count' => 1,
                'is_active' => true,
                'sort_order' => 9,
            ]
        );

        $bundleSystemIds = $this->attachCloudModules(
            $bundlePlan,
            array_keys(self::CLOUD_SYSTEMS),
            false,
            ['accounting']
        );
        $this->seedCloudPeriods($bundlePlan);

        $usersOption = PricingOption::firstOrCreate(
            ['pricing_plan_id' => $bundlePlan->id, 'name' => 'کاربر اضافه'],
            [
                'description' => 'کاربر اول رایگان است؛ هر کاربر اضافه ماهانه محاسبه می‌شود.',
                'type' => PricingOption::TYPE_PER_USER,
                'unit_label' => 'کاربر',
                'unit_price' => 1000000,
                'billing_mode' => PricingPlan::BILLING_MONTHLY,
                'min_quantity' => 0,
                'max_quantity' => 4,
                'default_quantity' => 0,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $this->seedCloudQuestions($product, $bundlePlan, $bundleSystemIds, $usersOption->id);
    }

    /**
     * Creates the cloud systems as the modules of a plan. Runs in two passes:
     * first every module row, then the prerequisite/exclusion rules which
     * reference the plan's own module ids.
     *
     * @return array<string, int> system code => module id on this plan
     */
    private function attachCloudModules(PricingPlan $plan, array $codes, bool $allBase, array $baseCodes = []): array
    {
        $prerequisiteMap = [
            'cash' => [['accounting']],
            'service' => [['cash']],
            'goods' => [['cash'], ['trade', 'production']],
            'tax' => [['service', 'goods']],
        ];

        $exclusionMap = [
            'trade' => ['production'],
            'production' => ['trade'],
            'service' => ['trade', 'production', 'goods'],
            'goods' => ['service'],
        ];

        $planModuleIds = [];

        // Pass 1: create all module rows.
        foreach ($codes as $index => $code) {
            [$name, $price, $description] = self::CLOUD_SYSTEMS[$code];
            $isBase = in_array($code, $baseCodes, true) || $allBase;

            $module = PricingModule::firstOrCreate(
                ['pricing_plan_id' => $plan->id, 'code' => $code],
                [
                    'name' => $name,
                    'description' => $description,
                    'category' => $code === 'payroll' ? PricingPlan::CATEGORY_ADDON : PricingPlan::CATEGORY_SYSTEM,
                    'price' => $price,
                    'billing_mode' => PricingPlan::BILLING_MONTHLY,
                    'is_required' => $isBase,
                    'is_default_selected' => $isBase,
                    'prerequisite_ids' => null,
                    'disabled_by_module_ids' => null,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            $planModuleIds[$code] = (int) $module->id;
        }

        // Pass 2: wire the structured prerequisite and exclusion rules.
        foreach ($codes as $code) {
            if (in_array($code, $baseCodes, true) || $allBase) {
                continue;
            }

            $updates = [];

            if (isset($prerequisiteMap[$code])) {
                $groups = array_map(
                    fn ($group) => array_map(
                        fn ($c) => $planModuleIds[$c],
                        array_filter($group, fn ($c) => isset($planModuleIds[$c]))
                    ),
                    $prerequisiteMap[$code]
                );
                $groups = array_values(array_filter($groups, fn ($group) => $group !== []));

                if ($groups !== []) {
                    $updates['prerequisite_ids'] = $groups;
                }
            }

            if (isset($exclusionMap[$code])) {
                $updates['disabled_by_module_ids'] = array_values(array_filter(
                    array_map(
                        fn ($c) => $planModuleIds[$c],
                        array_filter($exclusionMap[$code], fn ($c) => isset($planModuleIds[$c]))
                    )
                ));
            }

            if ($updates !== []) {
                PricingModule::where('pricing_plan_id', $plan->id)->where('code', $code)->update($updates);
            }
        }

        return $planModuleIds;
    }

    private function seedCloudPeriods(PricingPlan $plan): void
    {
        PricingPeriod::firstOrCreate(
            ['pricing_plan_id' => $plan->id, 'months' => 6],
            [
                'name' => '۶ ماهه',
                'free_months' => 0,
                'discount_percent' => 0,
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        PricingPeriod::firstOrCreate(
            ['pricing_plan_id' => $plan->id, 'months' => 12],
            [
                'name' => '۱۲ ماهه',
                'free_months' => 2,
                'discount_percent' => 0,
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );
    }

    private function seedCloudQuestions(Product $product, PricingPlan $bundlePlan, array $bundleSystemIds, int $usersOptionId): void
    {
        $select = fn (string $code) => ['action_type' => PricingAnswerAction::TYPE_SELECT_MODULE, 'target' => $bundleSystemIds[$code] ?? null];

        $questions = [
            'path' => [
                'question' => 'نوع فعالیت شما چیست؟',
                'help' => null,
                'type' => PricingQuestion::TYPE_SINGLE_CHOICE,
                'visibility' => null,
                'mode' => 'any',
                'sort' => 1,
                'options' => [
                    ['service', 'خدماتی', 'فروش خدمت، بدون انبار', ['cash', 'service']],
                    ['trade', 'بازرگانی', 'کالا می‌خرم و می‌فروشم', ['trade']],
                    ['production', 'تولیدی', 'کالا تولید می‌کنم', ['production']],
                    ['base', 'فقط امور مالی', 'فعلاً فقط حسابداری', []],
                ],
            ],
            'invoice' => [
                'question' => 'در کنار انبار به چه چیزی نیاز دارید؟',
                'help' => null,
                'type' => PricingQuestion::TYPE_SINGLE_CHOICE,
                'visibility' => [
                    ['question' => 'path', 'operator' => 'in', 'values' => ['trade', 'production']],
                ],
                'mode' => 'any',
                'sort' => 2,
                'options' => [
                    ['sale', 'فروش کالا', 'فاکتور فروش، دریافت و پرداخت و مودیان', ['cash', 'goods']],
                    ['cash', 'دریافت و پرداخت', 'صندوق، بانک و چک', ['cash']],
                    ['stock', 'فقط انبار', 'فقط موجودی و گردش کالا', []],
                ],
            ],
            'tax' => [
                'question' => 'به سامانه مؤدیان نیاز دارید؟',
                'help' => null,
                'type' => PricingQuestion::TYPE_BOOLEAN,
                'visibility' => [
                    ['question' => 'path', 'operator' => 'in', 'values' => ['service']],
                    ['question' => 'invoice', 'operator' => 'in', 'values' => ['sale']],
                ],
                'mode' => 'any',
                'sort' => 3,
                'options' => [
                    ['yes', 'بله', null, ['tax']],
                    ['no', 'خیر', null, []],
                ],
            ],
            'cashq' => [
                'question' => 'دریافت و پرداخت (صندوق، بانک، چک) لازم دارید؟',
                'help' => null,
                'type' => PricingQuestion::TYPE_BOOLEAN,
                'visibility' => [
                    ['question' => 'path', 'operator' => 'in', 'values' => ['base']],
                ],
                'mode' => 'any',
                'sort' => 4,
                'options' => [
                    ['yes', 'بله', null, ['cash']],
                    ['no', 'خیر', null, []],
                ],
            ],
            'payroll' => [
                'question' => 'حقوق و دستمزد می‌خواهید؟',
                'help' => null,
                'type' => PricingQuestion::TYPE_BOOLEAN,
                'visibility' => null,
                'mode' => 'any',
                'sort' => 5,
                'options' => [
                    ['yes', 'بله', null, ['payroll']],
                    ['no', 'خیر', null, []],
                ],
            ],
            'users' => [
                'question' => 'چند کاربر با نرم‌افزار کار می‌کنند؟',
                'help' => 'کاربر اول رایگان است؛ هر کاربر اضافه ماهانه محاسبه می‌شود.',
                'type' => PricingQuestion::TYPE_USER_COUNT,
                'visibility' => null,
                'mode' => 'any',
                'sort' => 6,
                'options' => [],
                'target_option_id' => $usersOptionId,
            ],
        ];

        foreach ($questions as $code => $definition) {
            $question = PricingQuestion::firstOrCreate(
                ['product_id' => $product->id, 'code' => $code],
                [
                    'question' => $definition['question'],
                    'help_text' => $definition['help'],
                    'input_type' => $definition['type'],
                    'visibility_rules' => $definition['visibility'],
                    'visibility_mode' => $definition['mode'],
                    'target_option_id' => $definition['target_option_id'] ?? null,
                    'is_required' => true,
                    'is_active' => true,
                    'sort_order' => $definition['sort'],
                ]
            );

            foreach ($definition['options'] as $index => [$value, $label, $description, $selectCodes]) {
                $option = PricingQuestionOption::firstOrCreate(
                    ['pricing_question_id' => $question->id, 'value' => $value],
                    [
                        'label' => $label,
                        'description' => $description,
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );

                $sort = 1;

                foreach ($selectCodes as $targetCode) {
                    $targetId = $bundleSystemIds[$targetCode] ?? null;

                    if (! $targetId) {
                        continue;
                    }

                    PricingAnswerAction::firstOrCreate(
                        ['pricing_question_option_id' => $option->id, 'action_type' => PricingAnswerAction::TYPE_SELECT_MODULE, 'target_module_id' => $targetId],
                        ['sort_order' => $sort++]
                    );
                }
            }
        }
    }

    private function taxRate(): TaxRate
    {
        return TaxRate::firstOrCreate(
            ['name' => 'مالیات بر ارزش افزوده ۱۰٪'],
            [
                'rate' => 10,
                'effective_from' => today()->toDateString(),
                'is_active' => true,
            ]
        );
    }

    private function slugify(string $value): string
    {
        $map = ['پایه' => 'payeh', 'استاندارد' => 'standard', 'پیشرفته' => 'pishrafte'];

        return $map[$value] ?? \Illuminate\Support\Str::slug($value) ?: 'level';
    }

    private function levelOrder(string $level): int
    {
        return ['پایه' => 1, 'استاندارد' => 2, 'پیشرفته' => 3][$level] ?? 9;
    }
}
