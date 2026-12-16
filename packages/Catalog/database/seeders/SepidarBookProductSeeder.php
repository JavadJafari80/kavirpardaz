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
    }

    /**
     * @return array{short_description: string, description: string, meta_title: string, meta_description: string, specifications: array<string, mixed>}
     */
    public static function officialCopy(): array
    {
        return [
            'short_description' => 'کتاب آموزش کاربردی سپیدار، ویرایش ۱۴۰۴، برای یادگیری سیستم‌های اصلی نرم‌افزار حسابداری سپیدار است.',
            'description' => 'کتاب «آموزش کاربردی سپیدار» آموزش پنج سیستم اصلی نرم‌افزار را همراه با سامانه مودیان، تنخواه‌گردان و یک سناریوی تمرینی در پایان کتاب پوشش می‌دهد. این کتاب برای دانشجویان، کارآموزان، مدرسان و کسانی نوشته شده که پیش از خرید می‌خواهند با سپیدار آشنا شوند.',
            'meta_title' => 'خرید کتاب آموزش نرم‌افزار سپیدار',
            'meta_description' => 'کتاب آموزش کاربردی سپیدار، ویرایش ۱۴۰۴، سیستم‌های حسابداری، دریافت و پرداخت، انبار، فروش، حقوق و دستمزد، سامانه مودیان و تنخواه‌گردان را آموزش می‌دهد.',
            'specifications' => [
                'eyebrow' => 'کتاب سپیدار · قیمت ثابت',
                'features_title' => 'سرفصل‌های کتاب',
                'features' => [
                    'سیستم حسابداری',
                    'سیستم دریافت و پرداخت',
                    'سیستم تأمین‌کنندگان و انبار',
                    'سیستم مشتریان و فروش',
                    'سیستم حقوق و دستمزد',
                    'سامانه مودیان',
                    'تنخواه‌گردان',
                    'سناریوی تمرینی پایان کتاب',
                ],
                'uses_title' => 'کاربرد',
                'uses' => [
                    'یادگیری عملی سپیدار هم‌زمان با ویرایش ۱۴۰۴ نرم‌افزار',
                    'آشنایی با مسیر کار پیش از خرید نسخه اصلی',
                ],
                'audience_title' => 'مخاطبان',
                'audience' => [
                    'دانشجویان و کارآموزان',
                    'مدرسان دوره‌های سپیدار',
                    'علاقه‌مندان به آشنایی با نرم‌افزار پیش از خرید',
                ],
            ],
        ];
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
