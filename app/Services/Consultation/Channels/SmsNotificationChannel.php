<?php

namespace App\Services\Consultation\Channels;

use App\Contracts\ConsultationNotificationChannel;
use App\Models\Consultation\ConsultationReservation;
use App\Services\Consultation\ConsultationSettings;

/**
 * کانال پیامک — در نسخه فعلی غیرفعال است و هرگز درخواست واقعی ارسال نمی‌کند.
 *
 * معماری اتصال آینده:
 *  - سوییچ: تنظیمات consultation_sms_enabled (از پنل مدیریت)
 *  - ارائه‌دهنده: کلید config('consultation.sms.provider') + رمز از .env
 *    (هرگز در دیتابیس متن ساده ذخیره نمی‌شود)
 *  - پیاده‌سازی: کافی است کلاس Provider این Interface را بپذیرد و در متد send
 *    درخواست HTTP ارائه‌دهنده فراخوانی شود؛ خطای ارسال هرگز رزرو/پرداخت را fail نمی‌کند.
 */
class SmsNotificationChannel implements ConsultationNotificationChannel
{
    public function send(ConsultationReservation $reservation, string $event, array $message): bool
    {
        // پیامک غیرفعال است — بدون هیچ درخواست خارجی
        if (! ConsultationSettings::smsEnabled()) {
            throw new \App\Exceptions\ConsultationNotificationSkipped('پیامک در تنظیمات فعال نشده است.');
        }

        $provider = (string) config('consultation.sms.provider', '');

        if ($provider === '' || ! config('consultation.sms.api_key_env')) {
            throw new \App\Exceptions\ConsultationNotificationSkipped('ارائه‌دهنده پیامکی پیکربندی نشده است.');
        }

        // نقطه اتصال آینده: فراخوانی ارائه‌دهنده پیامکی اینجا انجام می‌شود.
        // در نسخه فعلی به هیچ سرویس خارجی درخواستی ارسال نمی‌شود.
        throw new \App\Exceptions\ConsultationNotificationSkipped('ارائه‌دهنده پیامکی هنوز پیاده‌سازی نشده است.');
    }

    public function channelName(): string
    {
        return 'sms';
    }
}
