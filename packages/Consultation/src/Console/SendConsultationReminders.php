<?php

namespace Packages\Consultation\Console;

use Packages\Consultation\Jobs\SendConsultationNotification;
use Packages\Consultation\Models\ConsultationNotificationLog;
use Packages\Consultation\Models\ConsultationReservation;
use Illuminate\Console\Command;

/**
 * یادآوری زمان‌دار جلسات (۲۴ ساعت و ۱ ساعت قبل) — فقط جلسات قطعی.
 * از لاگ اعلان برای جلوگیری از ارسال تکراری استفاده می‌کند.
 */
class SendConsultationReminders extends Command
{
    protected $signature = 'consultation:send-reminders';

    protected $description = 'ارسال یادآوری ۲۴ ساعته و یک‌ساعته جلسات قطعی مشاوره';

    public function handle(): int
    {
        $windows = (array) config('consultation.reminders.before_hours', [24, 1]);
        $sent = 0;

        foreach ($windows as $hours) {
            $from = now()->addHours($hours)->subMinutes(30);
            $to = now()->addHours($hours)->addMinutes(30);

            $reservations = ConsultationReservation::query()
                ->where('status', ConsultationReservation::STATUS_CONFIRMED)
                ->whereBetween('starts_at', [$from, $to])
                ->get();

            foreach ($reservations as $reservation) {
                $event = $hours >= 24 ? 'reminder_24h' : 'reminder_1h';

                $alreadySent = ConsultationNotificationLog::query()
                    ->where('reservation_id', $reservation->id)
                    ->where('event', $event)
                    ->whereIn('status', ['sent', 'skipped'])
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                SendConsultationNotification::dispatch($reservation->id, $event);
                $sent++;
            }
        }

        $this->info($sent.' reminder(s) dispatched.');

        return self::SUCCESS;
    }
}
