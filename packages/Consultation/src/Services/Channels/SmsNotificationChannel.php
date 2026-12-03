<?php

namespace Packages\Consultation\Services\Channels;

use Packages\Consultation\Contracts\ConsultationNotificationChannel;
use Packages\Consultation\Exceptions\ConsultationNotificationSkipped;
use App\Helpers\FormatHelper;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Services\ConsultationSettings;
use App\Services\Sms\SmsPatternCatalog;
use App\Services\Sms\SmsPatternDispatcher;
use App\Services\Sms\SmsSettings;

/**
 * کانال پیامک مشاوره — از پترن مرکزی SmsPatternDispatcher استفاده می‌کند.
 */
class SmsNotificationChannel implements ConsultationNotificationChannel
{
    public function send(ConsultationReservation $reservation, string $event, array $message): bool
    {
        if (! ConsultationSettings::smsEnabled()) {
            throw new ConsultationNotificationSkipped('پیامک مشاوره در تنظیمات ماژول غیرفعال است.');
        }

        if (! SmsSettings::isEnabled() || ! SmsSettings::isConfigured()) {
            throw new ConsultationNotificationSkipped('پنل پیامکی سایت پیکربندی یا فعال نشده است.');
        }

        if ($event === 'admin_new_reservation' || trim((string) ($message['customer_message'] ?? '')) === '') {
            throw new ConsultationNotificationSkipped('این رخداد پیامک مشتری ندارد.');
        }

        $eventKey = SmsPatternCatalog::consultationEventKey($event);
        if ($eventKey === null) {
            throw new ConsultationNotificationSkipped('رویداد مشاوره به پترن پیامکی نگاشت نشده است.');
        }

        $mobile = (string) ($message['recipient'] ?? $reservation->mobile ?? '');
        if ($mobile === '') {
            throw new ConsultationNotificationSkipped('گیرنده پیامک خالی است.');
        }

        $date = FormatHelper::faDate($reservation->starts_at);
        $time = FormatHelper::faNum($reservation->starts_at->format('H:i'));
        $name = $reservation->fullName() !== '' ? $reservation->fullName() : 'مشتری';

        $variables = match ($eventKey) {
            'consultation.request_registered' => [
                'ORDER_NUMBER' => (string) $reservation->reservation_number,
            ],
            'consultation.request_confirmed',
            'consultation.cancelled',
            'consultation.completed' => [
                'NAME' => $name,
            ],
            'consultation.schedule_set',
            'consultation.reminder',
            'consultation.schedule_changed' => [
                'DATE' => $date,
                'TIME' => $time,
            ],
            default => [],
        };

        $result = app(SmsPatternDispatcher::class)->send(
            $eventKey,
            $mobile,
            $variables,
            ['dedupe_key' => 'consult:'.$reservation->id.':'.$event, 'dedupe_seconds' => 30]
        );

        if (! $result->success) {
            throw new \RuntimeException($result->message ?? 'ارسال پیامک ناموفق بود.');
        }

        return true;
    }

    public function channelName(): string
    {
        return 'sms';
    }
}
