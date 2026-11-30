<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Models\Turno;
use Carbon\Carbon;

class CrearTurnoLogin
{
    public function handle(Login $event)
    {
        $user   = $event->user;
        $userId = $user->id;

        // La administración de Sala de Eventos no trabaja turnos del hostal.
        if ($user->rol === 'casallama') {
            return;
        }

        // Admin y limpieza tienen turnos propios pero no cuentan como turno de recepción
        $esRecepcion = in_array($user->rol, ['recepcionista', 'empleado']);

        $turnoAbierto = Turno::where('usuario_id', $userId)
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->latest('inicio_turno')
            ->first();

        // Calcular el inicio del día hotelero actual (7am hoy, o 7am ayer si aún es madrugada)
        $diaHoteleroActual = (Carbon::now()->hour >= 7)
            ? Carbon::today()->setTime(7, 0)
            : Carbon::yesterday()->setTime(7, 0);

        // Si el turno propio está de un día hotelero anterior, lo cerramos.
        // (Con margen: el que entró a las 06:59 es el turno de la mañana.)
        // Hasta las 09:00 el de la noche puede volver a entrar y cerrarlo él con su conteo.
        if ($turnoAbierto && \App\Console\Commands\CortarTurnosDia::vieneDelDiaAnterior($turnoAbierto, $diaHoteleroActual)
            && (! $esRecepcion || \App\Console\Commands\CortarTurnosDia::pasoLaGracia($diaHoteleroActual))) {
            $turnoAbierto->update([
                'fin_turno'      => $diaHoteleroActual,
                'estado'         => 'cerrado',
                'cerrado_manual' => false,
            ]);
            $turnoAbierto = null;
        }

        // Si ya tiene un turno abierto vigente no crear otro
        if ($turnoAbierto) {
            return;
        }

        // Solo puede haber un turno de recepción en curso a la vez.
        // Si este usuario es de recepción y hay otro turno abierto, cerrarlo ahora.
        if ($esRecepcion) {
            // Nadie contó la caja: el reporte lo avisa. Si el turno viene del
            // día anterior, termina a las 07:00 (cambio de día), no ahora:
            // la mañana arranca de cero.
            Turno::where('estado', 'abierto')
                ->whereNull('fin_turno')
                ->where('usuario_id', '!=', $userId)
                ->whereHas('usuario', fn($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
                ->get()
                ->each(function ($t) use ($diaHoteleroActual) {
                    $t->update([
                        'fin_turno'      => \App\Console\Commands\CortarTurnosDia::vieneDelDiaAnterior($t, $diaHoteleroActual) ? $diaHoteleroActual : now(),
                        'estado'         => 'cerrado',
                        'cerrado_manual' => false,
                    ]);
                    app(\App\Services\CalificacionTurno::class)->guardar($t);
                });
        }

        $nuevo = Turno::create([
            'usuario_id'   => $userId,
            'inicio_turno' => Carbon::now(),
            'estado'       => 'abierto',
        ]);
        // Qué turno es y cuántos minutos tarde entró (para la calificación).
        if ($esRecepcion) {
            app(\App\Services\CalificacionTurno::class)->fichar($nuevo);
        }
    }
}
