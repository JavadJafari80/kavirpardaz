<?php

namespace Packages\Consultation\Database\Seeders;

use Packages\Settings\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات پیش‌فرض ماژول مشاوره — idempotent؛ اسرار ندارد.
 */
class ConsultationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'consultation_payment_deadline_minutes' => ['10', 'string'],
            'consultation_slot_minutes' => ['30', 'string'],
            'consultation_min_topics' => ['1', 'string'],
            'consultation_max_topics' => ['3', 'string'],
            'consultation_buffer_minutes' => ['0', 'string'],
            'consultation_min_lead_hours' => ['2', 'string'],
            'consultation_booking_horizon_days' => ['30', 'string'],
            'consultation_max_active_per_mobile' => ['2', 'string'],
            'consultation_phone_call_by' => ['consultant', 'string'],
            'consultation_sms_enabled' => ['0', 'boolean'],
            'consultation_cancellation_policy' => ['لغو جلسه تا ۱۲ ساعت قبل از شروع، امکان‌پذیر است.', 'string'],
            'consultation_reschedule_policy' => ['تغییر زمان جلسه تا ۱۲ ساعت قبل از شروع، از طریق پشتیبانی امکان‌پذیر است.', 'string'],
            'consultation_online_meeting_note' => ['لینک جلسه آنلاین پس از قطعی‌شدن رزرو برای شما ارسال می‌شود.', 'string'],
        ];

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
