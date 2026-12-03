<?php

namespace Packages\Store\Console;

use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Console\Command;

class ReleaseExpiredStoreReservations extends Command
{
    protected $signature = 'store:release-expired-reservations';

    protected $description = 'آزادسازی رزروهای منقضی‌شده موجودی فروشگاه مستقل';

    public function handle(StoreStockReservationService $reservations): int
    {
        $count = $reservations->expireReservations();
        $this->info("Released {$count} expired store stock reservations.");

        return self::SUCCESS;
    }
}
