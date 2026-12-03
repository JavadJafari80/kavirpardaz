<?php

namespace Packages\Consultation\Contracts;

use Packages\Consultation\Models\ConsultationReservation;

/**
 * قرارداد کانال‌های اطلاع‌رسانی ماژول مشاوره.
 *
 * برای اتصال به پنل پیامکی در آینده، فقط یک کلاس جدید این Interface را
 * پیاده‌سازی و در NotificationService ثبت می‌شود — بدون تغییر منطق رزرو/پرداخت.
 */
interface ConsultationNotificationChannel
{
    /**
     * @param  string  $event  رخداد: reservation_created | payment_confirmed | reservation_confirmed |
     *                          session_completed | reminder_24h | reminder_1h | reservation_rescheduled |
     *                          reservation_cancelled | admin_new_reservation
     * @param  array{title: string, message: string, recipient: ?string, payload: array}  $message
     * @return bool موفقیت ارسال (false = skipped/failed — هرگز Exception نشود)
     */
    public function send(ConsultationReservation $reservation, string $event, array $message): bool;

    public function channelName(): string;
}
