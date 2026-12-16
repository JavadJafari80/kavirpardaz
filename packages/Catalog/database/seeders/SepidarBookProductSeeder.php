<?php

namespace Packages\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\TaxRate;

/**
 * Registers the fixed-price Sepidar training book once, in the same Sepidar
 * menu group as the educational edition and directly after it.
 * An existing row keeps its name, price and publish state.
 * Description and specifications are refreshed to the registered book copy.
 */
class SepidarBookProductSeeder extends Seeder
{
    public const SLUG = 'sepidar-book';

    public const BASE_PRICE = 650000;

    public function run(): void
    {
        $tax = TaxRate::query()
            ->where('is_active', true)
            ->where('rate', 10)
            ->effectiveOn()
            ->orderBy('id')
            ->first();

        if (! $tax) {
            $tax = TaxRate::query()->create([
                'name' => 'مالیات بر ارزش افزوده ۱۰٪',
                'rate' => 10,
                'is_active' => true,
                'effective_from' => '2020-01-01',
            ]);
        }

        $category = $this->sepidarCategory();
        $copy = self::officialCopy();
        $educationalSort = Product::query()
            ->where('slug', SepidarEducationalProductSeeder::SLUG)
            ->value('sort_order');

        $product = Product::query()->firstOrCreate(
            ['slug' => self::SLUG],
            [
                'category_id' => $category?->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'SEPIDAR-BOOK',
                'name' => 'کتاب آموزش نرم‌افزار سپیدار',
                'menu_title' => 'کتاب سپیدار',
                'show_in_menu' => true,
                'short_description' => $copy['short_description'],
                'description' => $copy['description'],
                'specifications' => $copy['specifications'],
                'base_price' => self::BASE_PRICE,
                'price_type' => Product::PRICE_FIXED,
                'tax_rate_id' => $tax->id,
                'calculator_type' => Product::CALCULATOR_FIXED,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
                'is_featured' => false,
                'sort_order' => $educationalSort !== null ? ((int) $educationalSort) + 1 : 81,
                'cta_label' => 'خرید',
                'meta_title' => $copy['meta_title'],
                'meta_description' => $copy['meta_description'],
            ]
        );

        if ($category && ($product->category_id === null || $this->inCloudMenu($product->category))) {
            $product->update(['category_id' => $category->id]);
        }

        $this->syncOfficialPresentation($product);
    }

    /**
     * @return array{short_description: string, description: string, meta_title: string, meta_description: string, specifications: array<string, mixed>}
     */
    public static function officialCopy(): array
    {
        return [
            'short_description' => 'کتاب آموزش کاربردی سپیدار، ویرایش ۱۴۰0، برای یادگیری سیستم‌های اصلی نرم‌افزار حسابداری سپیدار است.',
            'description' => <<<'HTML'
<p>کتاب آموزش جامع نرم‌افزار حسابداری سپیدار همکاران سیستم، یک منبع آموزشی کاربردی و خودآموز برای یادگیری نحوه راه‌اندازی، تنظیمات و کار با سیستم‌های مختلف نرم‌افزار سپیدار است. این کتاب با هدف آموزش گام‌به‌گام فرآیندهای مالی و حسابداری تهیه شده و به کاربران کمک می‌کند تا با قابلیت‌ها و امکانات اصلی نرم‌افزار سپیدار آشنا شوند.</p>
<p>در این کتاب، علاوه بر مباحث پایه حسابداری، نحوه کار با سیستم‌های مختلف سپیدار به‌صورت مرحله‌ای آموزش داده شده است تا خوانندگان بتوانند دانش تئوری خود را به مهارت عملی تبدیل کنند.</p>
<p><strong>سرفصل‌های آموزشی کتاب:</strong></p>
<ul>
<li>
<p><strong>سیستم حسابداری:</strong> راه‌اندازی و تنظیمات حسابداری، تعریف کدینگ و سطوح حساب‌ها، ثبت اسناد حسابداری، عملیات پایان سال مالی، تهیه صورت‌های مالی و گزارش‌های قانونی.</p>
</li>
<li>
<p><strong>سیستم دریافت و پرداخت:</strong> تعریف حساب‌های بانکی، صندوق و تنخواه، ثبت دریافت‌ها و پرداخت‌ها، مدیریت چک‌ها، عملیات بانکی و تهیه صورت مغایرت بانکی.</p>
</li>
<li>
<p><strong>سیستم تأمین‌کنندگان و انبار:</strong> تعریف کالا و خدمات، ثبت فاکتورهای خرید، ورود و خروج کالا، انتقال بین انبارها، انبارگردانی و گزارش‌های انبار.</p>
</li>
<li>
<p><strong>سیستم مشتریان و فروش:</strong> تعریف انواع فروش، صدور پیش‌فاکتور و فاکتور فروش، ثبت برگشت از فروش، مدیریت طرف حساب‌ها و گزارش‌های فروش.</p>
</li>
<li>
<p><strong>سیستم حقوق و دستمزد:</strong> تعریف اطلاعات پرسنل، ثبت قراردادها، تنظیمات بیمه و مالیات، محاسبه حقوق ماهانه، عیدی، سنوات، مرخصی و تهیه خروجی‌های قانونی.</p>
</li>
</ul>
<p><strong>این کتاب مناسب چه کسانی است؟</strong></p>
<ul>
<li>
<p>دانشجویان و فارغ‌التحصیلان رشته حسابداری</p>
</li>
<li>
<p>حسابداران و کمک‌حسابداران</p>
</li>
<li>
<p>مدیران مالی و کارشناسان امور اداری</p>
</li>
<li>
<p>افرادی که قصد ورود به بازار کار حسابداری را دارند</p>
</li>
<li>
<p>کاربران نرم‌افزار سپیدار که می‌خواهند دانش و مهارت خود را در استفاده از سیستم‌های مختلف آن افزایش دهند.</p>
</li>
</ul>
<p><strong>ویژگی برجسته کتاب:</strong></p>
<p>آموزش مرحله‌به‌مرحله فرآیندهای مختلف نرم‌افزار سپیدار همراه با توضیحات کاربردی و مثال‌های عملی، این کتاب را به منبعی مناسب برای یادگیری و تمرین عملیات حسابداری در محیط نرم‌افزار تبدیل کرده است.</p>
<p>با مطالعه این کتاب می‌توانید با بخش‌های اصلی نرم‌افزار سپیدار آشنا شوید و آمادگی بیشتری برای انجام امور حسابداری در محیط‌های کاری به دست آورید.</p>
HTML,
            'meta_title' => 'خرید کتاب آموزش نرم‌افزار سپیدار',
            'meta_description' => 'کتاب آموزش کاربردی سپیدار، ویرایش ۱۴۰0، سیستم‌های حسابداری، دریافت و پرداخت، انبار، فروش، حقوق و دستمزد، سامانه مودیان و تنخواه‌گردان را آموزش می‌دهد.',
            'specifications' => [
                'eyebrow' => 'کتاب آموزشی سپیدار سیستم',
                'features_title' => 'سرفصل‌های آموزشی',
                'features' => [
                    'سیستم حسابداری و ثبت اسناد مالی',
                    'سیستم دریافت و پرداخت و عملیات بانکی',
                    'سیستم تأمین‌کنندگان و انبار',
                    'سیستم مشتریان و فروش',
                    'سیستم حقوق و دستمزد',
                    'عملیات پایان سال مالی',
                    'تهیه گزارش‌های مالی و قانونی',
                    'ارسال صورتحساب به سامانه مودیان',
                ],
                'uses_title' => 'کاربرد کتاب',
                'uses' => [
                    'یادگیری گام‌به‌گام راه‌اندازی و کار با نرم‌افزار حسابداری سپیدار',
                    'آشنایی با فرآیندهای مالی، حسابداری و انبارداری در محیط نرم‌افزار',
                    'تمرین عملی ثبت اسناد، فاکتورها، دریافت‌ها و پرداخت‌ها',
                    'آمادگی برای ورود به بازار کار حسابداری',
                    'آشنایی با فرآیندهای پایان سال مالی و تهیه گزارش‌های قانونی',
                ],
                'audience_title' => 'مخاطبان کتاب',
                'audience' => [
                    'دانشجویان و فارغ‌التحصیلان رشته حسابداری',
                    'حسابداران و کمک‌حسابداران',
                    'کارآموزان و علاقه‌مندان به یادگیری نرم‌افزار سپیدار',
                    'مدیران مالی و کارشناسان امور حسابداری',
                    'مدرسان و آموزشگاه‌های حسابداری',
                ],
            ],
        ];
    }

    private function syncOfficialPresentation(Product $product): void
    {
        $copy = self::officialCopy();

        $product->update([
            'short_description' => $copy['short_description'],
            'description' => $copy['description'],
            'specifications' => $copy['specifications'],
            'meta_title' => $copy['meta_title'],
            'meta_description' => $copy['meta_description'],
        ]);
    }

    private function sepidarCategory(): ?ProductCategory
    {
        return ProductCategory::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('menu_title', 'سپیدار')
                    ->orWhere('name', 'like', '%سپیدار%')
                    ->orWhere('slug', 'like', '%sepidar%');
            })
            ->where(function ($query) {
                $query->where(function ($sepidar) {
                    $sepidar->where('menu_title', 'سپیدار')
                        ->orWhereNull('menu_title');
                })->where('name', 'not like', '%ابری%')
                    ->where('slug', 'not like', '%cloud%');
            })
            ->orderByRaw("case when menu_title = 'سپیدار' then 0 else 1 end")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    private function inCloudMenu(?ProductCategory $category): bool
    {
        if (! $category) {
            return false;
        }

        return str_contains((string) $category->menu_title, 'ابری')
            || str_contains((string) $category->slug, 'cloud')
            || str_contains((string) $category->name, 'ابری');
    }
}
