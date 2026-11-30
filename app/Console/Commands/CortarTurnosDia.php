<?php

namespace App\Console\Commands;

use App\Models\Historial;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Cambio de día hotelero (07:00): cierra todo turno de recepción que venga
 * del día anterior y que el recepcionista no haya cerrado. El turno queda
 * terminado a las 07:00, pero el corte corre a las 09:00: el de la noche
 * termina a las 07:00 y necesita ese rato para contar la caja y cerrar él
 * mismo (22/11: a Jorge se le cortó a las 07:00:03 y ya no pudo cerrar). Así cada
 * mañana el registro arranca desde cero: antes un turno sin cerrar seguía
 * acumulando (Rosa, 31/10 19:21 → 02/11 07:38: 36 horas y S/ 1.090 de
 * dos días juntos). El recepcionista puede mandar igual su conteo después:
 * cerrarTurno() recupera el último turno cerrado del día.
 */
class CortarTurnosDia extends Command
{
    protected $signature = 'turnos:cortar-dia';

    /**
     * Un turno que empezó dentro de esta hora previa al corte es el de la
     * mañana que llegó temprano (Andrés, 03/11, 06:59), no el de la noche:
     * se deja seguir. Los de la noche empiezan ~19:00.
     */
    public const MARGEN_MINUTOS = 60;

    /** Minutos después de las 07:00 que tiene el turno de la noche para cerrar con su conteo antes del corte. */
    public const GRACIA_MINUTOS = 120;
    protected $description = 'Cierra a las 07:00 los turnos de recepción que vienen del día anterior';

    public function handle(): int
    {
        $corte = self::inicioDiaHotelero();

        if (! self::pasoLaGracia($corte)) {
            $this->info('Todavía dentro del plazo para cerrar a mano (hasta las ' . $corte->copy()->addMinutes(self::GRACIA_MINUTOS)->format('H:i') . '): no se corta nada.');

            return self::SUCCESS;
        }

        $abiertos = Turno::with('usuario')
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->where('inicio_turno', '<', $corte->copy()->subMinutes(self::MARGEN_MINUTOS))
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->get();

        foreach ($abiertos as $t) {
            $t->update(['fin_turno' => $corte, 'estado' => 'cerrado', 'cerrado_manual' => false]);
            app(\App\Services\CalificacionTurno::class)->guardar($t);
            Historial::create([
                'empresa_id' => $t->usuario?->empresa_id ?? 1,
                'usuario_id' => null,
                'accion'     => 'turno_cortado',
                'detalle'    => 'Turno de ' . ($t->usuario?->nombre ?? '?') . ' (desde ' . Carbon::parse($t->inicio_turno)->format('d/m H:i')
                    . ') cortado a las ' . $corte->format('d/m H:i') . ' por cambio de día: no se cerró a mano',
                'entidad'    => 'Turno',
                'entidad_id' => $t->id,
            ]);
        }

        $this->info($abiertos->count() . ' turno(s) cortado(s) a las ' . $corte->format('d/m H:i') . '.');

        return self::SUCCESS;
    }

    /** 07:00 de hoy, o de ayer si todavía es de madrugada (misma regla que CrearTurnoLogin). */
    public static function inicioDiaHotelero(): Carbon
    {
        $ahora = Carbon::now('America/Lima');

        return ($ahora->hour >= 7 ? $ahora->copy() : $ahora->copy()->subDay())->setTime(7, 0, 0);
    }

    /** ¿Ya venció el plazo que tiene el turno de la noche para cerrar a mano después de las 07:00? */
    public static function pasoLaGracia(?Carbon $corte = null): bool
    {
        $corte ??= self::inicioDiaHotelero();

        return Carbon::now('America/Lima')->gte($corte->copy()->addMinutes(self::GRACIA_MINUTOS));
    }

    /** ¿Este turno viene del día anterior (y no es el de la mañana que llegó temprano)? */
    public static function vieneDelDiaAnterior(Turno $t, ?Carbon $corte = null): bool
    {
        $corte ??= self::inicioDiaHotelero();

        return Carbon::parse($t->inicio_turno)->lt($corte->copy()->subMinutes(self::MARGEN_MINUTOS));
    }

    /**
     * Si un recepcionista sigue trabajando después del corte sin turno
     * abierto (le cortaron el suyo a las 07:00), se le abre uno desde el
     * corte: así lo que cobra desde las 07:00 queda en SU turno y el
     * cierre compara contra una ventana real, no contra 23 segundos.
     */
    public static function reabrirSiCortado(\App\Models\Usuario $u): ?Turno
    {
        if (! in_array($u->rol, ['recepcionista', 'empleado'], true)) {
            return null;
        }
        $abierto = Turno::where('usuario_id', $u->id)->where('estado', 'abierto')->whereNull('fin_turno')->exists();
        if ($abierto) {
            return null;
        }
        $corte = self::inicioDiaHotelero();
        // Solo el caso del que entró poco antes del corte: el de la noche
        // (que empezó ~19:00) manda su conteo sobre el turno cortado, no abre otro.
        $cortado = Turno::where('usuario_id', $u->id)->where('estado', 'cerrado')
            ->where('cerrado_manual', false)->where('fin_turno', $corte)
            ->where('inicio_turno', '>=', $corte->copy()->subMinutes(self::MARGEN_MINUTOS))->exists();
        if (! $cortado) {
            return null;
        }
        $otroAbierto = Turno::where('estado', 'abierto')->whereNull('fin_turno')
            ->where('usuario_id', '!=', $u->id)
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->exists();
        if ($otroAbierto) {
            return null; // ya hay otro turno de recepción en curso: no se duplica la caja
        }

        return app(\App\Services\CalificacionTurno::class)->fichar(
            Turno::create(['usuario_id' => $u->id, 'inicio_turno' => $corte, 'estado' => 'abierto']));
    }
}
