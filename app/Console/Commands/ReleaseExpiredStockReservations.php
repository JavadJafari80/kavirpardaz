<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * @deprecated Use store:release-expired-reservations — hw_* tables were dropped.
 */
class ReleaseExpiredStockReservations extends Command
{
    protected $signature = 'inventory:release-expired-reservations';

    protected $description = '[deprecated] آزادسازی رزروهای منقضی — به store:release-expired-reservations منتقل شد';

    public function handle(): int
    {
        $this->warn('Deprecated: use php artisan store:release-expired-reservations');

        return $this->call('store:release-expired-reservations');
    }
}
