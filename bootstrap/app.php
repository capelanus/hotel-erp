<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        /* El calculador de grupos vive en mihostal.example.com y envia el lead
           por el proxy /api/web/, asi que no puede traer token CSRF de este
           dominio. A cambio la ruta lleva throttle:6,1 y el formulario, honeypot. */
        $middleware->validateCsrfTokens(except: [
            'api/web/lead-grupo',
        ]);
        $middleware->alias([
            'solo_admin'      => \App\Http\Middleware\SoloAdmin::class,
            'admin_casallama' => \App\Http\Middleware\SoloAdministracionCasaLlama::class,
        ]);
        // El rol de Sala de Eventos no sale de su módulo.
        $middleware->web(append: [\App\Http\Middleware\LimitarCasaLlama::class]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('migraciones:recalcular-estados')->hourly();
        $schedule->command('migraciones:alerta-diaria')->dailyAt('09:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
