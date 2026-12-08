<?php

namespace Database\Seeders;

use Packages\Settings\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات غیرمحرمانه سایت — idempotent؛ مقادیر موجود را بازنویسی نمی‌کند.
 */
class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'site_title' => ['کویر پرداز ارگ', 'string'],
            'site_description' => ['نماینده فروش راهکاران ابری، سپیدار و دشت؛ استقرار آنلاین و حضوری، آموزش و پشتیبانی تخصصی', 'string'],
            'company_name' => ['شرکت پشتیبانی، مدیریت خدمات و ارتباطات کویر پرداز ارگ', 'string'],
            'website' => ['https://kavirpardaz.com', 'string'],
            'contact_phone' => ['056-33331999', 'string'],
            'contact_phone_2' => ['09155612742', 'string'],
            'contact_email' => ['info@kavirpardaz.com', 'string'],
            'address' => ['خراسان جنوبی، بیرجند، نبش طالقانی ۴، ساختمان بانک پاسارگاد، طبقه ۴، واحد ۷', 'string'],
            'working_hours' => ['شنبه تا چهارشنبه از ساعت ۹ صبح تا ۹ شب و پنجشنبه‌ها از ساعت ۹ صبح تا ۱۴', 'string'],
            'social_instagram' => ['https://instagram.com/Kavir.pardaz.arg', 'string'],
            'allow_registration' => ['1', 'boolean'],
            'email_verification_required' => ['0', 'boolean'],
            'maintenance_mode' => ['0', 'boolean'],
            'mail_mailer' => ['smtp', 'string'],
            'mail_host' => ['smtp.mailtrap.io', 'string'],
            'mail_port' => ['2525', 'string'],
        ];

        $this->ensureDefaults($defaults);
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $defaults
     */
    private function ensureDefaults(array $defaults): void
    {
        foreach ($defaults as $key => [$value, $type]) {
            if (Setting::query()->where('key', $key)->exists()) {
                continue;
            }

            Setting::query()->create([
                'key' => $key,
                'value' => $value,
                'type' => $type,
            ]);
        }
    }
}
