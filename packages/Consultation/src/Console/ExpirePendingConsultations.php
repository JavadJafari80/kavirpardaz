<?php

namespace Packages\Consultation\Console;

use Packages\Consultation\Services\ConsultationReservationService;
use Illuminate\Console\Command;

/**
 * انقضای رزروهای موقتی که مهلت پرداختشان گذشته است — زمان آزاد می‌شود.
 */
class ExpirePendingConsultations extends Command
{
    protected $signature = 'consultation:expire-pending';

    protected $description = 'انقضای رزروهای موقت مشاوره که مهلت پرداخت آنها گذشته است';

    public function handle(ConsultationReservationService $reservations): int
    {
        $count = $reservations->expirePending();

        $this->info($count.' pending consultation reservation(s) expired.');

        return self::SUCCESS;
    }
}
