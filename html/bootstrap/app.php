<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $maxAttempts = env('NOTIFICATION_RATE_LIMIT_MAX', 100);
        $decayMinutes = env('NOTIFICATION_RATE_LIMIT_DECAY', 1);

        $middleware->api(prepend: [
            "throttle:{$maxAttempts},{$decayMinutes}",
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
