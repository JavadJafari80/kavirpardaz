<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutSetting;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Models\AboutValue;
use Packages\Site\Services\AboutPageService;

/**
 * سیدر کامل صفحه درباره ما (تنظیمات، آمار، ارزش‌ها، همکاران، چارت سازمانی).
 *
 * قابل اجرای مجدد و idempotent است:
 * php artisan db:seed --class=Database\\Seeders\\AboutPageSeeder
 *
 * از پنل تنظیمات سایت → ابزارها نیز قابل اجراست.
 */
class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AboutPageService::class);
        $settings = $service->settings();

        $this->syncSettings($settings);
        $this->syncStats();
        $this->syncValues();
        $this->syncPartners();
        $this->syncOrgChart();
        $this->deactivateMilestones();

        $service->flushCache();
        $this->command?->info('AboutPageSeeder: محتوای کامل درباره ما همگام شد.');
    }

    private function syncSettings(AboutSetting $settings): void
    {
        $introImage = $this->ensureIntroImage($settings->intro_image);

        $settings->fill([
            'hero_badge' => 'نماینده فروش سپیدار، دشت و راهکاران ابری',
            'hero_title' => 'شرکت کویر پرداز ارگ',
            'hero_subtitle' => 'نماینده فروش راهکاران ابری، سپیدار و دشت؛ استقرار آنلاین و حضوری، آموزش و پشتیبانی تخصصی',
            'hero_button_label' => 'بیشتر با ما آشنا شوید',
            'hero_button_url' => '#about-intro',
            'intro_title' => 'درباره شرکت کویر پرداز ارگ',
            'intro_body' => 'شرکت پشتیبانی، مدیریت خدمات و ارتباطات کویر پرداز ارگ با هدف ارائه راهکارهای مالی و نرم‌افزاری تخصصی به کسب‌وکارها تأسیس شده است. این مجموعه نماینده فروش راهکاران ابری، سپیدار و دشت است و در مسیر انتخاب، استقرار آنلاین و حضوری، آموزش و بهره‌برداری صحیح از سیستم‌های مالی کنار مشتریان خود قرار دارد. ما باور داریم که خدمات ما فقط به فروش نرم‌افزار محدود نمی‌شود، بلکه از مرحله نیازسنجی، طراحی فرآیندها و آموزش تا پشتیبانی تخصصی همراه واقعی کسب‌وکارها هستیم. در کویر پرداز ارگ تمرکز اصلی بر استقرار اصولی سیستم‌های مالی، آموزش مرحله‌ای کاربران و استانداردسازی فرآیندهای حسابداری است.',
            'intro_image' => $introImage,
            'mission' => 'ارائه راهکارهایی فراتر از فروش نرم‌افزار؛ استقرار صحیح سیستم‌های مالی به‌صورت آنلاین و در محل، آموزش مؤثر کاربران و بهبود فرآیندهای سازمانی.',
            'vision' => 'همراهی کسب‌وکارها در مسیر استقرار اصولی و استفاده بهینه از راهکاران ابری، سپیدار و دشت.',
            'show_stats' => true,
            'show_values' => true,
            'values_title' => 'خدمات و اهداف کویر پرداز ارگ',
            'values_subtitle' => 'فروش، استقرار آنلاین و حضوری، آموزش و پشتیبانی راهکاران ابری، سپیدار و دشت',
            'show_partners' => true,
            'partners_title' => 'محصولات و همکاری‌ها',
            'partners_subtitle' => 'فعالیت حرفه‌ای در فروش و استقرار محصولات رسمی همکاران سیستم',
            'show_team' => false,
            'team_title' => 'تیم کویر پرداز ارگ',
            'team_subtitle' => 'افرادی که استقرار، آموزش و پشتیبانی را جلو می‌برند',
            'team_all_label' => '',
            'team_all_url' => '',
            'show_org_chart' => true,
            'org_chart_title' => 'چارت سازمانی',
            'show_timeline' => false,
            'timeline_title' => 'مسیر رشد ما',
            'timeline_subtitle' => 'مهم‌ترین ایستگاه‌های فعالیت شرکت',
            'show_cta' => true,
            'cta_title' => 'آماده پاسخگویی هستیم',
            'cta_body' => 'شرکت کویر پرداز ارگ از شنبه تا چهارشنبه از ساعت ۹ صبح تا ۹ شب و پنجشنبه‌ها از ساعت ۹ صبح تا ۱۴ آماده ارائه مشاوره و پاسخگویی است.',
            'cta_button_label' => 'تماس با ما',
            'cta_button_url' => '/contact',
            'meta_title' => 'درباره ما | کویر پرداز ارگ — نماینده فروش سپیدار، دشت و راهکاران ابری',
            'meta_description' => 'آشنایی با شرکت کویر پرداز ارگ؛ نماینده فروش راهکاران ابری، سپیدار و دشت با استقرار آنلاین و حضوری.',
        ])->save();
    }

    private function ensureIntroImage(?string $current): ?string
    {
        $seedSource = public_path('img/about/intro.jpg');
        $targetRelative = 'about/intro.jpg';
        $targetAbsolute = storage_path('app/public/'.$targetRelative);

        if (! is_file($seedSource)) {
            return $current;
        }

        File::ensureDirectoryExists(dirname($targetAbsolute));

        if (! is_file($targetAbsolute) || filesize($targetAbsolute) !== filesize($seedSource)) {
            File::copy($seedSource, $targetAbsolute);
        }

        return $targetRelative;
    }

    private function syncStats(): void
    {
        $desired = [
            ['icon' => 'fas fa-face-smile', 'value' => '۹۸٪', 'label' => 'جلب رضایت مشتریان', 'sort_order' => 1],
            ['icon' => 'fas fa-calendar-check', 'value' => '۲۵+', 'label' => 'سال تجربه امور مالی', 'sort_order' => 2],
        ];

        $keepLabels = collect($desired)->pluck('label')->all();
        AboutStat::query()->whereNotIn('label', $keepLabels)->delete();

        foreach ($desired as $row) {
            AboutStat::query()->updateOrCreate(
                ['label' => $row['label']],
                [
                    'icon' => $row['icon'],
                    'value' => $row['value'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function syncValues(): void
    {
        $desired = [
            ['title' => 'فروش راهکاران، سپیدار و دشت', 'description' => 'نماینده فروش محصولات مالی همکاران سیستم', 'icon' => 'fas fa-store', 'sort_order' => 1],
            ['title' => 'استقرار آنلاین و حضوری', 'description' => 'راه‌اندازی اصولی به‌صورت آنلاین یا در محل کسب‌وکار', 'icon' => 'fas fa-laptop-house', 'sort_order' => 2],
            ['title' => 'آموزش کاربردی', 'description' => 'آموزش حضوری و آنلاین کاربران', 'icon' => 'fas fa-chalkboard-user', 'sort_order' => 3],
            ['title' => 'کدینگ و فرآیندهای حسابداری', 'description' => 'طراحی کدینگ و فرآیندهای حسابداری تخصصی', 'icon' => 'fas fa-sitemap', 'sort_order' => 4],
            ['title' => 'پشتیبانی مستمر', 'description' => 'پشتیبانی فنی پس از استقرار', 'icon' => 'fas fa-headset', 'sort_order' => 5],
            ['title' => 'مشاوره استقرار', 'description' => 'مشاوره تخصصی انتخاب و استقرار سیستم‌های مالی', 'icon' => 'fas fa-comments', 'sort_order' => 6],
        ];

        $keepTitles = collect($desired)->pluck('title')->all();
        AboutValue::query()->whereNotIn('title', $keepTitles)->delete();

        foreach ($desired as $row) {
            AboutValue::query()->updateOrCreate(
                ['title' => $row['title']],
                [
                    'description' => $row['description'],
                    'icon' => $row['icon'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @return list<array{name: string, logo_path: ?string, website_url: ?string, description: string, sort_order: int}>
     */
    private function partnerCatalog(): array
    {
        return [
            ['name' => 'همکاران سیستم', 'logo_path' => 'img/partners/systemgroup.png', 'website_url' => 'https://www.systemgroup.net', 'description' => 'گروه نرم‌افزاری', 'sort_order' => 1],
            ['name' => 'سپیدار سیستم', 'logo_path' => 'img/partners/sepidar.png', 'website_url' => 'https://www.sepidarsystem.com', 'description' => 'نرم‌افزار حسابداری شرکتی', 'sort_order' => 2],
            ['name' => 'دشت', 'logo_path' => 'img/partners/dasht.png', 'website_url' => null, 'description' => 'نرم‌افزار فروشگاهی', 'sort_order' => 3],
            ['name' => 'راهکاران ابری', 'logo_path' => 'img/partners/rahkaran.png', 'website_url' => null, 'description' => 'ERP ابری همکاران سیستم', 'sort_order' => 4],
            ['name' => 'ولیمه سازان خاوران', 'logo_path' => 'img/partners/valimeh.svg', 'website_url' => null, 'description' => 'همکار تجاری', 'sort_order' => 10],
            ['name' => 'طلوع آسیا هوشمند', 'logo_path' => 'img/partners/tolou-asia.svg', 'website_url' => null, 'description' => 'همکار تجاری', 'sort_order' => 11],
            ['name' => 'تعاونی مصرف کویر تایر', 'logo_path' => 'img/partners/kavir-tire.png', 'website_url' => 'https://kavirtire.ir', 'description' => 'تعاونی مصرف کارکنان کویرتایر', 'sort_order' => 12],
            ['name' => 'سینا آموت', 'logo_path' => 'img/partners/sina-amoot.png', 'website_url' => 'https://www.amootsoft.com', 'description' => 'داده پردازی آموت', 'sort_order' => 13],
            ['name' => 'آبی سازان آرال', 'logo_path' => 'img/partners/aralsu.png', 'website_url' => 'https://aralsu.com', 'description' => 'مهندسی و تجهیزات آبی', 'sort_order' => 14],
            ['name' => 'بازرگانی شیبانی', 'logo_path' => 'img/partners/sheibani.svg', 'website_url' => null, 'description' => 'همکار بازرگانی', 'sort_order' => 15],
        ];
    }

    private function syncPartners(): void
    {
        $catalog = $this->partnerCatalog();
        $keepNames = collect($catalog)->pluck('name')->all();

        AboutPartner::query()->whereNotIn('name', $keepNames)->delete();

        foreach ($catalog as $row) {
            AboutPartner::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'logo_path' => $row['logo_path'],
                    'website_url' => $row['website_url'],
                    'description' => $row['description'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function syncOrgChart(): void
    {
        $desired = [
            [
                'name' => 'علیرضا احراری',
                'role_title' => 'ریاست',
                'department' => 'مدیریت',
                'level' => 1,
                'sort_order' => 1,
                'parent_name' => null,
            ],
            [
                'name' => 'علی پیله‌ور',
                'role_title' => 'مدیر مالی',
                'department' => 'مالی',
                'level' => 2,
                'sort_order' => 1,
                'parent_name' => 'علیرضا احراری',
            ],
            [
                'name' => 'سعیده رجبی',
                'role_title' => 'مدیر بازاریابی و فروش',
                'department' => 'بازاریابی و فروش',
                'level' => 2,
                'sort_order' => 2,
                'parent_name' => 'علیرضا احراری',
            ],
            [
                'name' => 'جواد جعفری',
                'role_title' => 'مدیر پشتیبانی و فنی',
                'department' => 'پشتیبانی و فنی',
                'level' => 2,
                'sort_order' => 3,
                'parent_name' => 'علیرضا احراری',
            ],
            [
                'name' => 'سارا نوزادی',
                'role_title' => 'کارشناس',
                'department' => 'مالی',
                'level' => 3,
                'sort_order' => 1,
                'parent_name' => 'علی پیله‌ور',
            ],
            [
                'name' => 'مهدیه سادات فضائلی',
                'role_title' => 'کارشناس بازاریابی و فروش',
                'department' => 'بازاریابی و فروش',
                'level' => 3,
                'sort_order' => 1,
                'parent_name' => 'سعیده رجبی',
            ],
        ];

        $keepNames = collect($desired)->pluck('name')->all();
        AboutTeamMember::query()->whereNotIn('name', $keepNames)->delete();

        $byName = [];
        foreach ($desired as $row) {
            $byName[$row['name']] = AboutTeamMember::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'role_title' => $row['role_title'],
                    'department' => $row['department'],
                    'level' => $row['level'],
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                    'show_in_chart' => true,
                    'parent_id' => null,
                ]
            );
        }

        foreach ($desired as $row) {
            $member = $byName[$row['name']];
            $parentId = $row['parent_name'] ? ($byName[$row['parent_name']]->id ?? null) : null;
            if ($member->parent_id !== $parentId) {
                $member->update(['parent_id' => $parentId]);
            }
        }
    }

    private function deactivateMilestones(): void
    {
        AboutMilestone::query()->update(['is_active' => false]);
    }
}
