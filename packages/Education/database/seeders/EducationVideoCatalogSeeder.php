<?php

namespace Packages\Education\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Packages\Education\Models\Category;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;

/**
 * دوره‌های ویدیویی سپیدار، دشت، راهکاران و سپیدار ابری را با ماژول و سرفصل می‌سازد.
 * فایل یا لینک ویدیو نمی‌سازد و دوره، عنوان یا قیمت موجود را بازنویسی نمی‌کند.
 */
class EducationVideoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalog() as $index => $courseData) {
            $category = Category::query()->firstOrCreate(
                ['slug' => $courseData['category_slug']],
                [
                    'name' => $courseData['category_name'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            $course = Course::query()->firstOrCreate(
                ['slug' => $courseData['slug']],
                [
                    'category_id' => $category->id,
                    'title' => $courseData['title'],
                    'excerpt' => $courseData['excerpt'],
                    'description' => $courseData['description'],
                    'instructor_name' => 'کویر پرداز ارگ',
                    'level' => 'all',
                    'price' => 0,
                    'is_free' => false,
                    'sale_enabled' => true,
                    'price_on_request' => true,
                    'is_published' => true,
                    'is_featured' => true,
                    'sort_order' => $index + 1,
                    'seo_title' => $courseData['title'],
                    'seo_description' => $courseData['excerpt'],
                ]
            );

            foreach ($courseData['modules'] as $moduleIndex => $moduleData) {
                $module = Module::query()->firstOrCreate(
                    ['course_id' => $course->id, 'slug' => $moduleData['slug']],
                    [
                        'title' => $moduleData['title'],
                        'description' => $moduleData['description'],
                        'price' => 0,
                        'is_free' => false,
                        'sale_enabled' => true,
                        'price_on_request' => true,
                        'is_published' => true,
                        'sort_order' => $moduleIndex + 1,
                    ]
                );

                foreach ($moduleData['chapters'] as $chapterIndex => $title) {
                    Chapter::query()->firstOrCreate(
                        ['module_id' => $module->id, 'title' => $title],
                        [
                            'price' => 0,
                            'is_free' => false,
                            'sale_enabled' => true,
                            'price_on_request' => true,
                            'is_published' => true,
                            'sort_order' => $chapterIndex + 1,
                        ]
                    );
                }
            }

            $this->refreshCounts($course);
        }

        Cache::forget('home.video_courses');
        $this->command?->info('دوره‌های ویدیویی نرم‌افزارها همگام شد.');
    }

    private function refreshCounts(Course $course): void
    {
        $moduleIds = Module::query()->where('course_id', $course->id)->pluck('id');
        $chapterIds = Chapter::query()->whereIn('module_id', $moduleIds)->pluck('id');

        $course->update([
            'module_count' => $moduleIds->count(),
            'chapter_count' => $chapterIds->count(),
            'video_count' => Video::query()->whereIn('chapter_id', $chapterIds)->count(),
        ]);
    }

    /**
     * @return list<array{category_slug: string, category_name: string, slug: string, title: string, excerpt: string, description: string, modules: list<array{slug: string, title: string, description: string, chapters: list<string>}>}>
     */
    private function catalog(): array
    {
        return [
            [
                'category_slug' => 'sepidar',
                'category_name' => 'آموزش سپیدار',
                'slug' => 'amoozesh-sepidar',
                'title' => 'آموزش ویدیویی سپیدار',
                'excerpt' => 'دوره آشنایی با نرم‌افزار حسابداری سپیدار، از ورود و تعریف شرکت تا سند، فروش و انبار.',
                'description' => 'این دوره برای یادگیری کار با نرم‌افزار حسابداری سپیدار چیده شده است. سرفصل‌ها مسیر کار روزمره را پوشش می‌دهند و ویدیوی هر سرفصل جداگانه اضافه می‌شود.',
                'modules' => [
                    [
                        'slug' => 'shoroo',
                        'title' => 'شروع کار با سپیدار',
                        'description' => 'ورود به نرم‌افزار و آماده‌سازی شرکت.',
                        'chapters' => ['ورود و محیط کاربری', 'تعریف شرکت و سال مالی', 'کاربران و دسترسی‌ها'],
                    ],
                    [
                        'slug' => 'hesabdari',
                        'title' => 'حسابداری',
                        'description' => 'کدینگ، سند حسابداری و گزارش‌های پایه.',
                        'chapters' => ['کدینگ حساب‌ها', 'صدور و ویرایش سند', 'گزارش‌های مالی'],
                    ],
                    [
                        'slug' => 'forosh-anbar',
                        'title' => 'فروش و انبار',
                        'description' => 'طرف حساب، فاکتور و گردش کالا.',
                        'chapters' => ['تعریف طرف حساب', 'صدور فاکتور فروش', 'تعریف کالا و رسید و حواله'],
                    ],
                ],
            ],
            [
                'category_slug' => 'dasht',
                'category_name' => 'آموزش دشت',
                'slug' => 'amoozesh-dasht',
                'title' => 'آموزش ویدیویی دشت',
                'excerpt' => 'دوره کار با نرم‌افزار فروشگاهی دشت برای صندوق، کالا و تسویه روزانه.',
                'description' => 'این دوره مسیر کار فروشگاه با نرم‌افزار دشت را از راه‌اندازی تا فروش و کنترل موجودی پیش می‌برد. ویدیوها بعداً روی همین سرفصل‌ها قرار می‌گیرند.',
                'modules' => [
                    [
                        'slug' => 'shoroo',
                        'title' => 'شروع کار با دشت',
                        'description' => 'ورود و آماده‌سازی فروشگاه.',
                        'chapters' => ['ورود به نرم‌افزار', 'تعریف فروشگاه و صندوق', 'تعریف کاربر فروش'],
                    ],
                    [
                        'slug' => 'foroosh',
                        'title' => 'فروش و صندوق',
                        'description' => 'فاکتور فروش و تسویه.',
                        'chapters' => ['ثبت فاکتور فروش', 'تخفیف و مرجوعی', 'تسویه و صندوق'],
                    ],
                    [
                        'slug' => 'kala',
                        'title' => 'کالا و موجودی',
                        'description' => 'کالا، بارکد و موجودی.',
                        'chapters' => ['تعریف کالا و بارکد', 'رسید ورود کالا', 'گزارش موجودی'],
                    ],
                ],
            ],
            [
                'category_slug' => 'rahkaran',
                'category_name' => 'آموزش راهکاران',
                'slug' => 'amoozesh-rahkaran',
                'title' => 'آموزش ویدیویی راهکاران',
                'excerpt' => 'دوره آشنایی با راهکاران ابری برای مالی، فروش و سرمایه انسانی.',
                'description' => 'این دوره معرفی کار با راهکاران ابری است. هر ماژول یک حوزه اصلی را جدا می‌کند و سرفصل‌ها بدون فایل ویدیو ساخته شده‌اند.',
                'modules' => [
                    [
                        'slug' => 'ashnaei',
                        'title' => 'آشنایی با راهکاران',
                        'description' => 'ورود و میز کار.',
                        'chapters' => ['معرفی محیط راهکاران', 'ورود و میز کار', 'ساختار سازمان'],
                    ],
                    [
                        'slug' => 'mali',
                        'title' => 'مالی',
                        'description' => 'حسابداری و دریافت و پرداخت.',
                        'chapters' => ['حساب‌ها و سند', 'دریافت و پرداخت', 'گزارش‌های مالی'],
                    ],
                    [
                        'slug' => 'sarmaye-ensani',
                        'title' => 'سرمایه انسانی و فروش',
                        'description' => 'پرسنل و فرآیند فروش.',
                        'chapters' => ['اطلاعات پرسنلی', 'کارکرد', 'فرآیند فروش'],
                    ],
                ],
            ],
            [
                'category_slug' => 'sepidar-cloud',
                'category_name' => 'آموزش سپیدار ابری',
                'slug' => 'amoozesh-sepidar-abri',
                'title' => 'آموزش ویدیویی سپیدار ابری',
                'excerpt' => 'دوره کار با سپیدار ابری، از ورود به فضای ابری تا عملیات روزانه حسابداری و فروش.',
                'description' => 'این دوره برای کاربران سپیدار ابری است. سرفصل‌ها مسیر شروع و عملیات روزانه را مشخص می‌کنند و ویدیو جداگانه به آن‌ها اضافه می‌شود.',
                'modules' => [
                    [
                        'slug' => 'shoroo',
                        'title' => 'شروع کار با سپیدار ابری',
                        'description' => 'ورود و شرکت.',
                        'chapters' => ['ورود به فضای ابری', 'شرکت و سال مالی', 'کاربران'],
                    ],
                    [
                        'slug' => 'amaliat',
                        'title' => 'عملیات روزانه',
                        'description' => 'حسابداری و فروش.',
                        'chapters' => ['ثبت سند', 'فاکتور فروش', 'گزارش‌های پرکاربرد'],
                    ],
                ],
            ],
        ];
    }
}
