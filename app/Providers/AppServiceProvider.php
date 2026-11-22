<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use App\Models\Order;
use App\Observers\OrderObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(Login::class, [LogAuthenticationActivity::class, 'handleLogin']);
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user && request()) {
                try {
                    app(\App\Services\Store\StoreCartService::class)
                        ->mergeGuestIntoUser(request(), $event->user);
                } catch (\Throwable) {
                    // سبد فروشگاه نباید ورود را متوقف کند
                }
            }
        });
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'handleLogout']);

        // قطعی‌شدن رزرو مشاوره پس از پرداخت موفق (فروشگاه store_* جدا است)
        Order::observe(OrderObserver::class);
    }
}
