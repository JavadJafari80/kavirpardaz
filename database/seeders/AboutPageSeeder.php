<?php

namespace Database\Seeders;

use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Models\AboutValue;
use Packages\Site\Services\AboutPageService;
use Illuminate\Database\Seeder;

/**
 * Seeds about-page content for Kavir Pardaz Argh:
 * sales partner for Rahkaran Cloud, Sepidar and Dasht with online/on-site deployment.
 */
class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AboutPageService::class);
        $settings = $service->settings();

        if (filled($settings->hero_title) || AboutStat::query()->exists() || AboutTeamMember::query()->exists()) {
            return;
        }

        $introBody = 'شرکت پشتیبانی، مدیریت خدمات و ارتباطات کویر پرداز ارگ با هدف ارائه راهکارهای مالی و نرم‌افزاری تخصصی به کسب‌وکارها تأسیس شده است. این مجموعه نماینده فروش راهکاران ابری، سپیدار و دشت است و در مسیر انتخاب، استقرار آنلاین و حضوری، آموزش و بهره‌برداری صحیح از سیستم‌های مالی کنار مشتریان خود قرار دارد. ما باور داریم که خدمات ما فقط به فروش نرم‌افزار محدود نمی‌شود، بلکه از مرحله نیازسنجی، طراحی فرآیندها و آموزش تا پشتیبانی تخصصی همراه واقعی کسب‌وکارها هستیم.';

        $settings->fill([
            'hero_badge' => 'نماینده فروش سپیدار، دشت و راهکاران ابری',
            'hero_title' => 'شرکت کویر پرداز ارگ',
            'hero_subtitle' => 'نماینده فروش راهکاران ابری، سپیدار و دشت؛ استقرار آنلاین و حضوری، آموزش و پشتیبانی تخصصی',
            'hero_button_label' => 'بیشتر با ما آشنا شوید',
            'hero_button_url' => '#about-intro',
            'intro_title' => 'درباره شرکت کویر پرداز ارگ',
            'intro_body' => $introBody,
            'mission' => 'ارائه راهکارهایی فراتر از فروش نرم‌افزار؛ استقرار صحیح سیستم‌های مالی به‌صورت آنلاین و در محل، آموزش مؤثر کاربران و بهبود فرآیندهای سازمانی.',
            'vision' => 'همراهی کسب‌وکارها در مسیر استقرار اصولی و استفاده بهینه از راهکاران ابری، سپیدار و دشت.',
            'show_stats' => true,
            'show_values' => true,
            'show_partners' => true,
            'partners_title' => 'محصولات و همکاری‌ها',
            'partners_subtitle' => '',
            'show_team' => false,
            'show_org_chart' => false,
            'show_timeline' => false,
            'show_cta' => true,
            'cta_title' => 'آماده پاسخگویی هستیم',
            'cta_body' => 'شنبه تا چهارشنبه ۹ صبح تا ۹ شب و پنجشنبه‌ها ۹ صبح تا ۱۴.',
            'cta_button_label' => 'تماس با ما',
            'cta_button_url' => '/contact',
            'meta_title' => 'درباره ما | کویر پرداز ارگ — نماینده فروش سپیدار، دشت و راهکاران ابری',
            'meta_description' => 'آشنایی با شرکت کویر پرداز ارگ؛ نماینده فروش راهکاران ابری، سپیدار و دشت با استقرار آنلاین و حضوری.',
        ])->save();

        AboutStat::query()->delete();
        AboutStat::insert([
            ['icon' => 'fas fa-face-smile', 'value' => '۹۸٪', 'label' => 'جلب رضایت مشتریان', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['icon' => 'fas fa-calendar-check', 'value' => '۲۵+', 'label' => 'سال تجربه امور مالی', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        if (AboutValue::query()->doesntExist()) {
            AboutValue::insert([
                ['title' => 'فروش راهکاران، سپیدار و دشت', 'description' => 'نمایندگی فروش محصولات مالی همکاران سیستم', 'icon' => 'fas fa-store', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'استقرار آنلاین و حضوری', 'description' => 'راه‌اندازی اصولی به‌صورت آنلاین یا در محل کسب‌وکار', 'icon' => 'fas fa-laptop-house', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'آموزش کاربردی', 'description' => 'آموزش حضوری و آنلاین کاربران', 'icon' => 'fas fa-chalkboard-user', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'پشتیبانی مستمر', 'description' => 'پشتیبانی فنی پس از استقرار', 'icon' => 'fas fa-headset', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (AboutPartner::query()->doesntExist()) {
            AboutPartner::insert([
                ['name' => 'همکاران سیستم', 'logo_path' => null, 'website_url' => 'https://www.systemgroup.net', 'description' => 'گروه نرم‌افزاری', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'سپیدار سیستم', 'logo_path' => null, 'website_url' => 'https://www.sepidarsystem.com', 'description' => 'نرم‌افزار حسابداری شرکتی', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'دشت', 'logo_path' => null, 'website_url' => null, 'description' => 'نرم‌افزار فروشگاهی', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'راهکاران ابری', 'logo_path' => null, 'website_url' => null, 'description' => 'ERP ابری همکاران سیستم', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        AboutTeamMember::query()->delete();
        AboutMilestone::query()->delete();

        $service->flushCache();
        $this->command?->info('AboutPageSeeder: محتوای درباره ما برای راهکاران ابری، سپیدار و دشت آماده شد.');
    }
}
