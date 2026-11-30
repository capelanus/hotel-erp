<?php

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schedule;

// Límite del grupo "api" (routes/api.php). Se define aquí porque este
// proyecto no tiene RouteServiceProvider.
RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
    ->by($request->user()?->id ?: $request->ip()));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ical:sync')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Cierra como no-show las reservas cuya llegada pasó hace más de N horas
// sin check-in (N en config/reservas.php). 00:30 hora de Lima.
Schedule::command('reservas:no-show')
    ->dailyAt('00:30')
    ->withoutOverlapping();

// Vacía la cola de webhooks hacia n8n (no hay worker de colas en este
// servidor: la tabla webhook_entregas hace de cola).
Schedule::command('webhooks:enviar')
    ->everyMinute()
    ->withoutOverlapping();

// Reintenta los avisos de WhatsApp (Cloud API) que no salieron al momento.
Schedule::command('whatsapp:enviar')
    ->everyMinute()
    ->withoutOverlapping();

// Cambio de día hotelero: los turnos de recepción que vienen del día anterior
// y nadie cerró quedan terminados a las 07:00, para que cada mañana arranque
// de cero. Corre a las 09:00: el de la noche tiene hasta entonces para cerrar
// él mismo con su conteo (CortarTurnosDia::GRACIA_MINUTOS).
Schedule::command('turnos:cortar-dia')
    ->dailyAt('09:00')
    ->timezone('America/Lima')
    ->withoutOverlapping();

// Cierra las noches guardadas que pasaron su fecha (máx. 45 días). No borra
// nada: quedan como vencidas para poder auditar la plata. 00:45 hora de Lima,
// después del barrido de no-shows.
Schedule::command('noches:expirar')
    ->dailyAt('00:45')
    ->withoutOverlapping();

// Anonimiza la identidad del huésped en las reservas que pasaron el plazo de
// conservación (config reservas.purga_dias). NO borra la fila: las fechas, el
// tipo y la tarifa se quedan para que cuadren ocupación e ingresos.
// Está programado porque /privacidad/ publica ese plazo: sin este barrido la
// política prometería un borrado que nadie ejecuta. 03:15 de Lima, lejos de
// los otros barridos nocturnos.
Schedule::command('reservas:purgar')
    ->dailyAt('03:15')
    ->timezone('America/Lima')
    ->withoutOverlapping();
