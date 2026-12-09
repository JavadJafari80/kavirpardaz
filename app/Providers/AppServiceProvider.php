<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Sales\Models\Order;
use App\Observers\OrderObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // هاست‌هایی که symlink ندارند: دیسک public روی public/storage
        try {
            app(\App\Services\Admin\CoreMaintenanceService::class)->applyFilesystemOverrides();
        } catch (\Throwable) {
            // ابزار نگهداری نباید بوت اپ را بشکند
        }

        Event::listen(Login::class, [LogAuthenticationActivity::class, 'handleLogin']);
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user && request()) {
                try {
                    app(\Packages\Store\Services\StoreCartService::class)
                        ->mergeGuestIntoUser(request(), $event->user);
                } catch (\Throwable) {
                    // سبد فروشگاه نباید ورود را متوقف کند
                }
            }
        });
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'handleLogout']);

        // قطعی‌شدن رزرو مشاوره پس از پرداخت موفق (فروشگاه store_* جدا است)
        Order::observe(OrderObserver::class);

        // Legacy customer-id URLs resolve to the latest negotiation for that customer.
        Route::bind('negotiation', function (string $value) {
            return MarketerNegotiation::query()->find($value)
                ?? MarketerNegotiation::query()
                    ->where('customer_id', $value)
                    ->orderByDesc('id')
                    ->firstOrFail();
        });
    }
}
