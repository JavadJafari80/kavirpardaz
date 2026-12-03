<?php

namespace Packages\Consultation\Database\Seeders;

use Packages\Consultation\Models\ConsultationConsultant;
use Packages\Consultation\Models\ConsultationDuration;
use Packages\Consultation\Models\ConsultationMeetingType;
use Packages\Consultation\Models\ConsultationPricingRule;
use Packages\Consultation\Models\ConsultationTopic;
use Packages\Consultation\Models\ConsultationWorkingHour;
use Illuminate\Database\Seeder;

/**
 * داده‌های اولیه ماژول مشاوره — همه از پنل مدیریت قابل ویرایش هستند.
 */
class ConsultationSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- مدت‌های جلسه ----------
        $durations = [
            ['minutes' => 15, 'title' => '۱۵ دقیقه', 'sort_order' => 1],
            ['minutes' => 30, 'title' => '۳۰ دقیقه', 'sort_order' => 2],
            ['minutes' => 45, 'title' => '۴۵ دقیقه', 'sort_order' => 3],
            ['minutes' => 60, 'title' => '۶۰ دقیقه', 'sort_order' => 4],
            ['minutes' => 90, 'title' => '۹۰ دقیقه', 'sort_order' => 5],
        ];
        foreach ($durations as $d) {
            ConsultationDuration::firstOrCreate(['minutes' => $d['minutes']], $d + ['is_active' => true]);
        }
        $durationId = fn ($minutes) => ConsultationDuration::where('minutes', $minutes)->value('id');

        // ---------- انواع برگزاری ----------
        $types = [
            ['key' => 'phone', 'title' => 'جلسه تلفنی', 'description' => 'مشاوره تلفنی با کارشناس — بدون نیاز به اینترنت.', 'settings' => ['call_direction' => 'consultant'], 'sort_order' => 1],
            ['key' => 'online', 'title' => 'جلسه آنلاین (تماس تصویری)', 'description' => 'تماس تصویری با لینک جلسه که پس از قطعی‌شدن ارسال می‌شود.', 'settings' => [], 'sort_order' => 2],
            ['key' => 'in_person', 'title' => 'جلسه حضوری', 'description' => 'دیدار حضوری در محل شرکت کویر پرداز ارگ.', 'settings' => ['address' => ''], 'sort_order' => 3],
        ];
        foreach ($types as $t) {
            ConsultationMeetingType::firstOrCreate(['key' => $t['key']], $t + ['is_active' => true]);
        }
        $typeId = fn ($key) => ConsultationMeetingType::where('key', $key)->value('id');

        // ---------- موضوعات مشاوره (پیشنهادی مأموریت — از پنل قابل ویرایش) ----------
        $topics = [
            ['title' => 'مشاوره خرید و انتخاب نرم‌افزار سپیدار', 'description' => 'انتخاب نسخه مناسب سپیدار متناسب با اندازه و نیاز کسب‌وکار شما.', 'icon' => 'fas fa-box', 'sort_order' => 1, 'base_price' => 3000000],
            ['title' => 'مشاوره انتخاب نسخه مناسب دشت', 'description' => 'راهنمای انتخاب پلن فروشگاهی دشت برای کسب‌وکار شما.', 'icon' => 'fas fa-store', 'sort_order' => 2, 'base_price' => 3000000],
            ['title' => 'مشاوره راه‌اندازی و استقرار نرم‌افزار', 'description' => 'برنامه‌ریزی استقرار، انتقال داده و راه‌اندازی سیستم.', 'icon' => 'fas fa-gears', 'sort_order' => 3, 'base_price' => 5000000],
            ['title' => 'مشاوره حسابداری و مالیاتی', 'description' => 'پاسخ به پرسش‌های حسابداری، اظهارنامه و مالیات.', 'icon' => 'fas fa-calculator', 'sort_order' => 4, 'base_price' => 6000000],
            ['title' => 'مشاوره سامانه مؤدیان و صورتحساب الکترونیکی', 'description' => 'راه‌اندازی و تنظیمات صورتحساب الکترونیکی در سامانه مؤدیان.', 'icon' => 'fas fa-file-invoice', 'sort_order' => 5, 'base_price' => 5000000],
            ['title' => 'مشاوره سپیدار ابری', 'description' => 'انتخاب پلن و راه‌اندازی نسخه ابری سپیدار.', 'icon' => 'fas fa-cloud', 'sort_order' => 6, 'base_price' => 3000000],
            ['title' => 'مشاوره ارتقا یا تغییر نرم‌افزار', 'description' => 'بررسی مسیر مهاجرت از نرم‌افزار فعلی به سپیدار یا ارتقای نسخه.', 'icon' => 'fas fa-arrow-up-right-dots', 'sort_order' => 7, 'base_price' => null],
            ['title' => 'سایر موضوعات', 'description' => 'هر پرسش دیگر مرتبط با نرم‌افزارهای مالی و حسابداری.', 'icon' => 'fas fa-comments', 'sort_order' => 8, 'base_price' => null],
        ];
        foreach ($topics as $t) {
            ConsultationTopic::firstOrCreate(['title' => $t['title']], $t + ['is_active' => true]);
        }

        // ---------- مشاور پیش‌فرض ----------
        ConsultationConsultant::firstOrCreate(['name' => 'کارشناسان فروش کویر پرداز ارگ'], ['title' => 'تیم مشاوره فنی و فروش', 'is_active' => true]);

        // ---------- برنامه کاری پیش‌فرض: شنبه تا پنجشنبه ۹ تا ۱۷ با استراحت ۱۳ تا ۱۴ ----------
        // Carbon dayOfWeek: 0=یکشنبه، 1=دوشنبه، 2=سه‌شنبه، 3=چهارشنبه، 4=پنجشنبه، 5=جمعه، 6=شنبه
        $workdays = [6, 0, 1, 2, 3, 4]; // شنبه تا پنجشنبه — جمعه تعطیل
        foreach ($workdays as $day) {
            ConsultationWorkingHour::firstOrCreate(
                ['day_of_week' => $day, 'start_time' => '09:00'],
                ['end_time' => '13:00', 'capacity' => 1, 'buffer_minutes' => 15, 'is_active' => true]
            );
            ConsultationWorkingHour::firstOrCreate(
                ['day_of_week' => $day, 'start_time' => '14:00'],
                ['end_time' => '18:00', 'capacity' => 1, 'buffer_minutes' => 15, 'is_active' => true]
            );
        }

        // ---------- قوانین قیمت‌گذاری پیش‌فرض (مطابق مأموریت) ----------
        // مدل ۱: قیمت بر اساس مدت
        $durationPrices = [15 => 2000000, 30 => 3500000, 45 => 5000000, 60 => 6500000];
        foreach ($durationPrices as $minutes => $price) {
            ConsultationPricingRule::firstOrCreate(
                ['title' => 'تعرفه جلسه '.$minutes.' دقیقه‌ای'],
                ['rule_type' => 'duration', 'match_duration_id' => $durationId($minutes), 'amount' => $price, 'amount_type' => 'fixed', 'priority' => 100, 'is_active' => true]
            );
        }

        // مدل ۲: قیمت بر اساس نوع برگزاری
        $typePrices = ['phone' => 3000000, 'online' => 4000000, 'in_person' => 6000000];
        foreach ($typePrices as $key => $price) {
            ConsultationPricingRule::firstOrCreate(
                ['title' => 'تعرفه جلسه '.($key === 'phone' ? 'تلفنی' : ($key === 'online' ? 'آنلاین' : 'حضوری'))],
                ['rule_type' => 'meeting_type', 'match_meeting_type_id' => $typeId($key), 'amount' => $price, 'amount_type' => 'fixed', 'priority' => 100, 'is_active' => true]
            );
        }

        // مدل ۴: قیمت ترکیبی (مدت + نوع) — خاص‌تر از تک‌عاملی‌ها
        $comboPrices = [
            ['duration' => 30, 'type' => 'phone', 'amount' => 3500000, 'title' => 'ترکیبی: تلفنی ۳۰ دقیقه'],
            ['duration' => 30, 'type' => 'online', 'amount' => 4000000, 'title' => 'ترکیبی: آنلاین ۳۰ دقیقه'],
            ['duration' => 60, 'type' => 'in_person', 'amount' => 8000000, 'title' => 'ترکیبی: حضوری ۶۰ دقیقه'],
        ];
        foreach ($comboPrices as $combo) {
            ConsultationPricingRule::firstOrCreate(
                ['title' => $combo['title']],
                [
                    'rule_type' => 'combo',
                    'match_duration_id' => $durationId($combo['duration']),
                    'match_meeting_type_id' => $typeId($combo['type']),
                    'amount' => $combo['amount'],
                    'amount_type' => 'fixed',
                    'priority' => 50,
                    'is_active' => true,
                ]
            );
        }

        // مدل ۵: هزینه اضافه موضوع دوم به بعد
        $surcharges = ['مشاوره خرید و انتخاب نرم‌افزار سپیدار' => 1500000, 'مشاوره حسابداری و مالیاتی' => 2000000];
        foreach ($surcharges as $title => $amount) {
            ConsultationPricingRule::firstOrCreate(
                ['title' => 'هزینه اضافه: '.$title],
                ['rule_type' => 'topic_surcharge', 'match_topic_id' => ConsultationTopic::where('title', $title)->value('id'), 'amount' => $amount, 'amount_type' => 'fixed', 'priority' => 100, 'is_active' => true]
            );
        }

        // تخفیف نمونه: جلسات آنلاین ۱۰٪ — غیرفعال به‌عنوان نمونه مدیریت‌پذیر
        ConsultationPricingRule::firstOrCreate(
            ['title' => 'تخفیف نمونه جلسات آنلاین (۱۰٪)'],
            ['rule_type' => 'discount', 'match_meeting_type_id' => $typeId('online'), 'amount' => 10, 'amount_type' => 'percent', 'priority' => 100, 'is_active' => false]
        );

        $this->command->info('Consultation module seeded.');
    }
}
