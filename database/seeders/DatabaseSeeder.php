<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * سیدر اصلی استقرار — همه ماژول‌ها با php artisan db:seed اجرا می‌شوند.
 *
 * SmsPatternSeeder فقط alias برای SmsSystemSeeder است و جداگانه صدا زده نمی‌شود.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // ——— دسترسی و کاربران ———
            RolesSeeder::class,
            AdminUsersSeeder::class,
            AdminSectionsSeeder::class,
            RoleAccessSeeder::class,
            DefaultUserRolesSeeder::class,

            // ——— جغرافیا ———
            ProvincesSeeder::class,
            CitiesSeeder::class,

            // ——— تنظیمات پایه سایت / پرداخت / فروشگاه ———
            SiteSettingsSeeder::class,
            PaymentSettingsSeeder::class,
            StoreSettingsSeeder::class,

            // ——— اسناد نرم‌افزار ———
            SoftwareDocumentTemplateSeeder::class,

            // ——— پیامک ———
            SmsSystemSeeder::class,

            // ——— مشاوره ———
            ConsultationSettingsSeeder::class,
            ConsultationSeeder::class,

            // ——— کاتالوگ نرم‌افزار و قیمت‌گذاری ———
            // ترتیب مهم: ابتدا محصول demo سپیدار، سپس ماشین‌حساب‌ها
            CatalogDemoSeeder::class,
            RahkaranProductsSeeder::class,
            PricingPlanDemoSeeder::class,
            PricingSystemSeeder::class,

            // ——— فروشگاه سخت‌افزار ———
            StoreShopDemoSeeder::class,

            // ——— مقالات و اخبار ———
            ArticlesDemoSeeder::class,

            // ——— صفحه درباره ما ———
            AboutPageSeeder::class,
        ]);
    }
}
