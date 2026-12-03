<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CheckRoleAccess;
use Packages\Marketing\Http\Middleware\EnsureApprovedMarketer;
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
            'marketer' => EnsureApprovedMarketer::class,
        ]);

        // Note: /payment/callback stays outside the "web" group (no CSRF);
        // authenticity is enforced by gateway verify/signature. Payment
        // initiate uses web+CSRF and orderNumber+trackingCode possession.

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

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
