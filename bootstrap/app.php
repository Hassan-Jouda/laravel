<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\RequestMetrics::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\SetLanguage::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['identity_number', 'lookup', 'body', 'tracking_code', 'token', 'card', 'otp', 'recovery']);
        $exceptions->report(function (\Throwable $exception) {
            if (app()->isProduction()) {
                \Illuminate\Support\Facades\Log::channel('operations')->error('application_error', [
                    'request_id'=>app()->bound('request') ? request()->attributes->get('sanad.request') : null,
                    'type'=>$exception::class,
                    'file'=>basename($exception->getFile()),
                    'line'=>$exception->getLine(),
                ]);
                return false;
            }
        });
    })->create();
