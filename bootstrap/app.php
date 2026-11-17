<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CheckRoleAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require base_path('routes/admin.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'AdminMiddleware' => AdminMiddleware::class,
            'CheckRoleAccess' => CheckRoleAccess::class,
        ]);

        // Note: the bank callback routes (/payment/callback, /payment/initiate/*)
        // are registered outside the "web" middleware group in routes/admin.php,
        // so Laravel's CSRF layer does not apply to them; their payloads are
        // authenticated by the gateway adapters instead.

        $middleware->preventRequestsDuringMaintenance(except: [
            'admin',
            'admin/*',
            'login',
            'logout',
            'password/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
