<?php

namespace Packages\Education\Database\Seeders;

use Illuminate\Database\Seeder;
use Packages\Education\Models\Category;

/**
 * فقط دسته‌بندی‌های خالی را در صورت نبودن می‌سازد.
 * دوره، قیمت، مدرس و ویدئو ساخته نمی‌شود و ردیف موجود بازنویسی نمی‌شود.
 */
class EducationSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['آموزش سپیدار', 'sepidar'],
            ['آموزش دشت', 'dasht'],
            ['آموزش راهکاران', 'rahkaran'],
            ['آموزش حسابداری', 'accounting'],
            ['آموزش مالیات', 'tax'],
            ['آموزش اکسل', 'excel'],
            ['آموزش نرم‌افزارهای اداری', 'office'],
            ['سایر آموزش‌های تخصصی', 'specialized'],
        ];

        foreach ($categories as $index => [$name, $slug]) {
            Category::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
