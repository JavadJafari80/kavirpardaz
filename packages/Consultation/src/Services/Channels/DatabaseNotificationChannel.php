<?php

namespace Packages\Consultation\Services\Channels;

use Packages\Consultation\Contracts\ConsultationNotificationChannel;
use Packages\Consultation\Models\ConsultationReservation;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Log;

/**
 * اعلان داخلی سیستم — اطلاع‌رسانی مدیران از طریق جدول user_notifications (سیستم موجود).
 * برای رخدادهای مدیریتی (رزرو جدید، پرداخت موفق، لغو) استفاده می‌شود.
 */
class DatabaseNotificationChannel implements ConsultationNotificationChannel
{
    /** رخدادهایی که ارزش اطلاع به مدیر را دارند */
    private const ADMIN_EVENTS = [
        'reservation_created',
        'admin_new_reservation',
        'payment_confirmed',
        'reservation_cancelled',
        'session_completed',
    ];

    public function send(ConsultationReservation $reservation, string $event, array $message): bool
    {
        if (! in_array($event, self::ADMIN_EVENTS, true)) {
            return false;
        }

        $admins = User::query()
            ->whereHas('roles', fn ($query) => $query->where('role_type', '!=', 'user'))
            ->get();

        foreach ($admins as $admin) {
            UserNotification::create([
                'user_id' => $admin->id,
                'type' => $event,
                'title' => $message['title'],
                'message' => $message['admin_message'] ?? $message['message'],
                'data' => [
                    'reservation_number' => $reservation->reservation_number,
                    'amount' => $reservation->amount_total,
                ],
            ]);
        }

        return true;
    }

    public function channelName(): string
    {
        return 'database';
    }
}
