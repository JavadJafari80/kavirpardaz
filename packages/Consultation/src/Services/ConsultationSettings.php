<?php

namespace Packages\Consultation\Services;

use Packages\Settings\Helpers\SettingsHelper;

/**
 * تنظیمات ماژول مشاوره — همه مقادیر از پنل مدیریت قابل تغییر هستند
 * و در جدول settings با پیشوند consultation_ ذخیره می‌شوند.
 */
class ConsultationSettings
{
    public static function paymentDeadlineMinutes(): int
    {
        return max(5, (int) SettingsHelper::get('consultation_payment_deadline_minutes', 10));
    }

    /** دقت گام‌های ساعت آزاد (دقیقه) */
    public static function slotMinutes(): int
    {
        return max(5, (int) SettingsHelper::get('consultation_slot_minutes', 30));
    }

    public static function minTopics(): int
    {
        return max(1, (int) SettingsHelper::get('consultation_min_topics', 1));
    }

    public static function maxTopics(): int
    {
        return max(1, (int) SettingsHelper::get('consultation_max_topics', 3));
    }

    /** قیمت پایه پیش‌فرض وقتی هیچ قانونی مطابق نیست (nullable) */
    public static function defaultPrice(): ?int
    {
        $value = SettingsHelper::get('consultation_default_price');

        return $value !== null && $value !== '' ? max(0, (int) $value) : null;
    }

    /** فاصله پیش‌فرض بین جلسات (دقیقه) وقتی بازه کاری مقدار نداشته باشد */
    public static function bufferMinutes(): int
    {
        return max(0, (int) SettingsHelper::get('consultation_buffer_minutes', 0));
    }

    /** حداقل فاصله زمانی از الان تا اولین رزرو ممکن (ساعت) */
    public static function minLeadHours(): int
    {
        return max(0, (int) SettingsHelper::get('consultation_min_lead_hours', 2));
    }

    /** تا چند روز آینده بتوان رزرو کرد */
    public static function bookingHorizonDays(): int
    {
        return max(1, (int) SettingsHelper::get('consultation_booking_horizon_days', 30));
    }

    /** حداکثر رزرو فعال هم‌زمان برای یک شماره موبایل */
    public static function maxActivePerMobile(): int
    {
        return max(1, (int) SettingsHelper::get('consultation_max_active_per_mobile', 2));
    }

    public static function cancellationPolicy(): string
    {
        return (string) SettingsHelper::get('consultation_cancellation_policy', 'لغو جلسه تا ۱۲ ساعت قبل از شروع، امکان‌پذیر است.');
    }

    public static function reschedulePolicy(): string
    {
        return (string) SettingsHelper::get('consultation_reschedule_policy', 'تغییر زمان جلسه تا ۱۲ ساعت قبل از شروع، از طریق پشتیبانی امکان‌پذیر است.');
    }

    public static function onlineMeetingNote(): string
    {
        return (string) SettingsHelper::get('consultation_online_meeting_note', 'لینک جلسه آنلاین پس از قطعی‌شدن رزرو برای شما ارسال می‌شود.');
    }

    public static function address(): string
    {
        return (string) SettingsHelper::get('consultation_address', SettingsHelper::get('address', ''));
    }

    /** چه کسی در جلسه تلفنی تماس را برقرار کند: consultant | customer */
    public static function phoneCallBy(): string
    {
        return in_array(SettingsHelper::get('consultation_phone_call_by'), ['consultant', 'customer'], true)
            ? (string) SettingsHelper::get('consultation_phone_call_by')
            : 'consultant';
    }

    /** سوییچ فعال‌سازی پیامک — پیش‌فرض خاموش (اتصال آینده) */
    public static function smsEnabled(): bool
    {
        return (bool) SettingsHelper::get('consultation_sms_enabled', false);
    }

    public static function set(string $key, $value, string $type = 'string'): void
    {
        SettingsHelper::set($key, $value, $type);
    }
}
