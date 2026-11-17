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
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'handleLogout']);

        // ماژول مشاوره: قطعی‌شدن رزرو پس از پرداخت موفق سفارش متصل
        Order::observe(OrderObserver::class);
    }
}
