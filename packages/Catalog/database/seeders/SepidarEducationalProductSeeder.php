<?php

namespace Packages\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\ProductImage;
use Packages\Catalog\Models\TaxRate;

/**
 * Registers the fixed-price educational Sepidar edition once.
 * Existing rows are left untouched so an admin edit or a past order snapshot stays as it is.
 */
class SepidarEducationalProductSeeder extends Seeder
{
    public const SLUG = 'sepidar-educational-edition';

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

        $category = ProductCategory::query()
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

        $product = Product::query()->firstOrCreate(
            ['slug' => self::SLUG],
            [
                'category_id' => $category?->id,
                'type' => Product::TYPE_SOFTWARE,
                'sku' => 'SEPIDAR-EDU-EDITION',
                'name' => 'نسخه آموزشی نرم‌افزار سپیدار',
                'menu_title' => 'نسخه آموزشی سپیدار',
                'show_in_menu' => true,
                'short_description' => self::officialCopy()['short_description'],
                'description' => self::officialCopy()['description'],
                'specifications' => self::officialCopy()['specifications'],
                'base_price' => 2000000,
                'price_type' => Product::PRICE_FIXED,
                'tax_rate_id' => $tax->id,
                'calculator_type' => Product::CALCULATOR_FIXED,
                'is_active' => true,
                'publish_status' => Product::PUBLISH_PUBLISHED,
                'is_featured' => false,
                'sort_order' => 80,
                'cta_label' => 'خرید',
                'hero_image' => self::officialImages()[0]['path'],
                'meta_title' => self::officialCopy()['meta_title'],
                'meta_description' => self::officialCopy()['meta_description'],
            ]
        );

        if ($category && $product->category_id !== $category->id) {
            $current = $product->category;
            $inCloudMenu = $current && (
                str_contains((string) $current->menu_title, 'ابری')
                || str_contains((string) $current->slug, 'cloud')
                || str_contains((string) $current->name, 'ابری')
            );

            if ($product->category_id === null || $inCloudMenu) {
                $product->update(['category_id' => $category->id]);
            }
        }

        $this->syncOfficialPresentation($product);
    }

    /**
     * Copy and images taken from the producer's page. Price, name and sale mode stay as registered.
     *
     * @return array{short_description: string, description: string, meta_title: string, meta_description: string, specifications: array<string, mixed>}
     */
    public static function officialCopy(): array
    {
        return [
            'short_description' => 'نسخه آموزشی سپیدار، ابزاری برای یادگیری کامل نرم‌افزار حسابداری سپیدار است.',
            'description' => 'نسخه آموزشی سپیدار، ابزاری عالی برای یادگیری کامل نرم‌افزار حسابداری سپیدار است. با استفاده از این نسخه، شما به تمام امکانات این نرم‌افزار، از جمله موارد زیر دسترسی خواهید داشت.',
            'meta_title' => 'خرید نسخه آموزشی نرم‌افزار سپیدار',
            'meta_description' => 'نسخه آموزشی نرم‌افزار سپیدار همکاران سیستم دقیقاً مطابق محصول اصلی است و همه سیستم‌های سپیدار همکاران سیستم را شامل می‌شود.',
            'specifications' => [
                'source_url' => 'https://www.sepidarsystem.com/education/training-edtion/',
                'features_title' => 'امکانات نسخه آموزشی',
                'features' => [
                    'سیستم‌های حسابداری، انبار، حقوق و دستمزد، دریافت و پرداخت، سامانه مودیان، تنخواه‌گردان، مشتریان و فروش، پیمانکاری، دارایی ثابت و سیستم تولید',
                    'امکان ثبت ۱۰۰ سند',
                    'استفاده بدون محدودیت زمانی',
                    'یک هفته پشتیبانی رایگان، پس از نصب نرم‌افزار',
                    'راهنمای متنی استفاده از نرم‌افزار',
                    'ویدئو راهنمای نصب و رفع خطاهای احتمالی',
                    'امکان حذف و ایجاد شرکت جدید و ثبت مجدد اطلاعات',
                    'امکان ثبت اطلاعات پایه به صورت نامحدود',
                    'دسترسی به آخرین آپدیت‌ها',
                    'امکان نصب مجدد نرم‌افزار و ثبت مجدد اسناد',
                ],
                'uses_title' => 'کاربردهای نسخه آموزشی سپیدار سیستم',
                'uses_intro' => 'نسخه آموزشی سپیدار، ابزاری قدرتمند برای یادگیری نرم‌افزار سپیدار است. این نسخه کاربردهای متنوعی برای افراد دارد:',
                'uses' => [
                    'تمرین در کلاس‌های آموزشی',
                    'یادگیری خودآموز',
                    'آشنایی با نرم‌افزار پیش از خرید',
                    'ارائه پروژه به عنوان نمونه کار',
                ],
                'audience_title' => 'مخاطبان نسخه آموزشی سپیدار',
                'audience_intro' => 'خرید نسخه آموزشی سپیدار به افراد زیر توصیه می‌شود:',
                'audience' => [
                    'دانشجویان و دانش‌آموزان',
                    'کارآموزان آموزشگاه‌های آزاد حسابداری',
                    'اساتید دانشگاه و مدارس فنی و حرفه‌ای',
                    'علاقه‌مندان به آشنایی با نرم‌افزار پیش از خرید',
                ],
            ],
        ];
    }

    /**
     * @return list<array{path: string, alt: string, is_primary: bool}>
     */
    public static function officialImages(): array
    {
        return [
            [
                'path' => 'img/products/sepidar-educational/feature-table.png',
                'alt' => 'نمای داشبورد نرم‌افزار سپیدار در صفحه نسخه آموزشی',
                'is_primary' => true,
            ],
            [
                'path' => 'img/products/sepidar-educational/education-laptop.png',
                'alt' => 'نمای نرم‌افزار سپیدار روی لپ‌تاپ در صفحه نسخه آموزشی',
                'is_primary' => false,
            ],
            [
                'path' => 'img/products/sepidar-educational/audience.png',
                'alt' => 'مخاطب نسخه آموزشی سپیدار در محیط آموزش',
                'is_primary' => false,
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
            'hero_image' => self::officialImages()[0]['path'],
        ]);

        $product->images()
            ->where('path', 'like', 'img/products/sepidar-educational/%')
            ->delete();

        foreach (self::officialImages() as $index => $image) {
            if (! is_file(public_path($image['path']))) {
                continue;
            }

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $image['path'],
                'alt' => $image['alt'],
                'sort_order' => $index,
                'is_primary' => $image['is_primary'],
            ]);
        }
    }
}
