<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LogAuthenticationActivity
{
    public function handleLogin(Login $event): void
    {
        ActivityLogger::log(
            'login',
            'ورود به سیستم: '.$event->user->email,
            'auth',
            $event->user
        );
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user) {
            return;
        }

        ActivityLogger::log(
            'logout',
            'خروج از سیستم: '.$event->user->email,
            'auth',
            $event->user
        );
    }
}
