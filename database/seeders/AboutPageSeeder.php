<?php

namespace Database\Seeders;

use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Models\AboutValue;
use Packages\Site\Services\AboutPageService;
use Illuminate\Database\Seeder;

class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AboutPageService::class);
        $settings = $service->settings();

        if (filled($settings->hero_title) || AboutStat::query()->exists() || AboutTeamMember::query()->exists()) {
            return;
        }

        $settings->fill([
            'hero_badge' => 'درباره ما',
            'hero_title' => 'کویر پرداز ارگ، همراهی مطمئن در مسیر رشد کسب‌وکار شما',
            'hero_subtitle' => 'ما با تکیه بر تخصص، تجربه و تعهد، راهکارهای نرم‌افزاری و سخت‌افزاری را برای رشد پایدار سازمان‌ها فراهم می‌کنیم.',
            'hero_button_label' => 'بیشتر با ما آشنا شوید',
            'hero_button_url' => '#mission',
            'intro_title' => 'کویر پرداز ارگ',
            'intro_body' => $settings->intro_body ?: 'شرکت کویر پرداز ارگ با تمرکز بر راهکارهای حسابداری، فروشگاهی و زیرساخت فناوری، کنار کسب‌وکارها ایستاده است.',
            'mission' => 'ارائه راهکارهای دقیق، قابل اعتماد و کاربردی برای مدیریت مالی و عملیاتی سازمان‌ها، همراه با پشتیبانی حرفه‌ای.',
            'vision' => 'تبدیل شدن به مرجع قابل اعتماد کسب‌وکارها در مسیر دیجیتال‌سازی و رشد پایدار.',
            'show_stats' => true,
            'show_values' => false,
            'show_partners' => true,
            'partners_title' => 'همکاران و شرکای تجاری',
            'partners_subtitle' => '',
            'show_team' => false,
            'team_title' => '',
            'team_subtitle' => '',
            'team_all_label' => '',
            'team_all_url' => '',
            'show_org_chart' => true,
            'show_timeline' => true,
            'timeline_title' => 'مسیر رشد',
            'timeline_subtitle' => '',
            'show_cta' => true,
            'cta_title' => 'آماده همکاری با شما هستیم',
            'cta_body' => 'برای مشاوره رایگان و دریافت پیشنهاد متناسب با نیاز کسب‌وکارتان با ما در ارتباط باشید.',
            'cta_button_label' => 'تماس با ما',
            'cta_button_url' => '/consultation',
            'meta_title' => 'درباره ما | کویر پرداز ارگ',
            'meta_description' => 'آشنایی با مأموریت، چشم‌انداز، تیم و مسیر رشد شرکت کویر پرداز ارگ.',
        ])->save();

        AboutStat::query()->delete();
        AboutStat::insert([
            ['icon' => 'fas fa-users', 'value' => '+۵۰', 'label' => 'همکار متخصص', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['icon' => 'fas fa-box', 'value' => '+۱۰۰۰', 'label' => 'پروژه موفق', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['icon' => 'fas fa-headset', 'value' => '+۱۰', 'label' => 'سال تجربه درخشان', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['icon' => 'fas fa-handshake', 'value' => '+۵۰۰', 'label' => 'مشتری وفادار', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        if (AboutValue::query()->doesntExist()) {
            AboutValue::insert([
                ['title' => 'اعتماد و امانت', 'description' => 'حفظ اطلاعات و تعهد در قراردادها', 'icon' => 'fas fa-shield-halved', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'کیفیت و دقت', 'description' => 'استقرار استاندارد و مستندسازی شفاف', 'icon' => 'fas fa-check-double', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'پشتیبانی مستمر', 'description' => 'همراهی بعد از فروش، نه فقط تا تحویل', 'icon' => 'fas fa-headset', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'نوآوری کاربردی', 'description' => 'ارتقای ابزارها متناسب با نیاز واقعی کسب‌وکار', 'icon' => 'fas fa-lightbulb', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (AboutPartner::query()->doesntExist()) {
            AboutPartner::insert([
                ['name' => 'سپیدار سیستم', 'logo_path' => null, 'website_url' => 'https://www.sepidarsystem.com', 'description' => 'نرم‌افزار حسابداری', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'همکاران سیستم', 'logo_path' => null, 'website_url' => 'https://www.systemgroup.net', 'description' => 'گروه نرم‌افزاری', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'دشت', 'logo_path' => null, 'website_url' => null, 'description' => 'راهکار فروشگاهی', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'مایکروسافت', 'logo_path' => null, 'website_url' => 'https://www.microsoft.com', 'description' => null, 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'ادوبی', 'logo_path' => null, 'website_url' => 'https://www.adobe.com', 'description' => null, 'sort_order' => 5, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        AboutTeamMember::query()->delete();
        $ceo = AboutTeamMember::create([
            'name' => 'زهرا حسینی',
            'role_title' => 'مدیر پشتیبانی',
            'department' => 'پشتیبانی',
            'bio' => null,
            'linkedin_url' => 'https://linkedin.com',
            'telegram_url' => 'https://t.me/',
            'level' => 1,
            'sort_order' => 1,
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutTeamMember::create([
            'parent_id' => $ceo->id,
            'name' => 'علی محمدی',
            'role_title' => 'مدیر فنی',
            'department' => 'فنی',
            'linkedin_url' => 'https://linkedin.com',
            'telegram_url' => 'https://t.me/',
            'level' => 2,
            'sort_order' => 1,
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutTeamMember::create([
            'parent_id' => $ceo->id,
            'name' => 'سارا احمدی',
            'role_title' => 'کارشناس فروش',
            'department' => 'فروش',
            'linkedin_url' => 'https://linkedin.com',
            'instagram_url' => 'https://instagram.com/',
            'level' => 2,
            'sort_order' => 2,
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutTeamMember::create([
            'parent_id' => $ceo->id,
            'name' => 'رضا کریمی',
            'role_title' => 'کارشناس استقرار',
            'department' => 'فنی',
            'telegram_url' => 'https://t.me/',
            'level' => 2,
            'sort_order' => 3,
            'is_active' => true,
            'show_in_chart' => true,
        ]);

        AboutMilestone::query()->delete();
        AboutMilestone::insert([
            ['year_label' => '۱۳۹۵', 'title' => 'تأسیس شرکت', 'description' => null, 'icon' => 'fas fa-rocket', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['year_label' => '۱۳۹۸', 'title' => 'گسترش خدمات', 'description' => null, 'icon' => 'fas fa-chart-line', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['year_label' => '۱۴۰۱', 'title' => 'راه‌اندازی فروشگاه آنلاین', 'description' => null, 'icon' => 'fas fa-cart-shopping', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['year_label' => '۱۴۰۳', 'title' => 'رشد و توسعه بیشتر', 'description' => null, 'icon' => 'fas fa-trophy', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $service->flushCache();
        $this->command?->info('AboutPageSeeder: محتوای نمونه صفحه درباره ما آماده شد.');
    }
}
