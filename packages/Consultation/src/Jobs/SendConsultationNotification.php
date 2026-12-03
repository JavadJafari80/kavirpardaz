<?php

namespace Packages\Consultation\Jobs;

use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * اطلاع‌رسانی مشاوره روی صف — خطای ارسال هرگز رزرو/پرداخت را fail نمی‌کند.
 * (درگاه صف فعلی sync است؛ ساختار برای سوییچ آینده به database/redis آماده است.)
 */
class SendConsultationNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public int $reservationId,
        public string $event,
    ) {}

    public function handle(NotificationService $notifications): void
    {
        $reservation = ConsultationReservation::find($this->reservationId);

        if (! $reservation) {
            return;
        }

        $notifications->notify($reservation, $this->event);
    }

    public function failed(\Throwable $e): void
    {
        \Illuminate\Support\Facades\Log::warning('consultation notification job failed permanently', [
            'reservation_id' => $this->reservationId,
            'event' => $this->event,
            'error' => $e->getMessage(),
        ]);
    }
}
