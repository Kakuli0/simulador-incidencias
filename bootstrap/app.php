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
        $middleware->alias([
            '2fa' => \PragmaRX\Google2FALaravel\Middleware::class,
            'enforce_2fa_setup' => \App\Http\Middleware\Enforce2FaSetup::class,
            'rol' => \App\Http\Middleware\ComprobarRol::class,
            'asignacion.pendiente' => \App\Http\Middleware\CheckAsignacionPendiente::class,
            'conversacion.propia' => \App\Http\Middleware\CheckConversacionPropia::class,
            'conversacion.detalle' => \App\Http\Middleware\GetConversacionDetalle::class,
            'modo.simulacro' => \App\Http\Middleware\GetModoSimulacro::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
