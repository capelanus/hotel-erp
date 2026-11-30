<?php

namespace App\Console\Commands;

use App\Enums\EstadoReserva;
use App\Models\Estancia;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use App\Support\Nombre;
use Illuminate\Console\Command;

/**
 * Vincula a mano una reserva con la estancia que le corresponde, cuando el
 * emparejado automático de reservas:sanear no la encontró (nombres con
 * erratas, apellidos distintos, etc.).
 *
 * No mueve dinero a caja: la estancia ya cerró su cobro en su día. Lo que
 * hace es cerrar el ciclo de la reserva (→ llego) y marcar sus abonos como
 * aplicados a esa estadía.
 */
class VincularReservaEstancia extends Command
{
    protected $signature = 'reservas:vincular {reserva : ID de la reserva} {estancia : ID de la estancia} {--aplicar : Ejecuta el cambio}';
    protected $description = 'Vincula una reserva con su estancia real (caso que el saneamiento no pudo emparejar)';

    public function handle(ReservaLifecycle $lifecycle): int
    {
        $reserva  = Reserva::with('abonos')->find($this->argument('reserva'));
        $estancia = Estancia::with(['cliente', 'habitacion'])->find($this->argument('estancia'));

        if (! $reserva || ! $estancia) {
            $this->error('No existe la reserva o la estancia indicada.');
            return self::FAILURE;
        }

        if ($estancia->reserva_id && $estancia->reserva_id !== $reserva->id) {
            $this->error("La estancia #{$estancia->id} ya está vinculada a la reserva #{$estancia->reserva_id}.");
            return self::FAILURE;
        }

        if ($reserva->estancia_id === $estancia->id && $reserva->estado === EstadoReserva::Llego->value) {
            $this->info('Ya estaban vinculadas. Nada que hacer.');
            return self::SUCCESS;
        }

        if (! $reserva->estadoEnum()->puedeIrA(EstadoReserva::Llego)) {
            $this->error("La reserva está «{$reserva->estadoEnum()->label()}» y no admite pasar a check-in realizado.");
            return self::FAILURE;
        }

        $sim = Nombre::similitud($reserva->nombre_huesped, $estancia->cliente?->nombre);
        $this->table(['campo', 'reserva #' . $reserva->id, 'estancia #' . $estancia->id], [
            ['huésped',  $reserva->nombre_huesped, $estancia->cliente?->nombre ?? '—'],
            ['fecha',    $reserva->fecha_llegada->format('d/m/Y'), $estancia->checkin_fecha->format('d/m/Y')],
            ['noches',   $reserva->noches, $estancia->noches ?? '—'],
            ['habitación', $reserva->habitacion?->numero ?? 'sin asignar', $estancia->habitacion?->numero ?? '—'],
            ['dinero',   'abonado S/ ' . number_format($reserva->total_abonado, 2) . ' de S/ ' . number_format($reserva->total, 2),
                         'cobrado S/ ' . number_format($estancia->monto_cancelado ?? 0, 2)],
            ['estado',   $reserva->estadoEnum()->label(), $estancia->estado],
            ['parecido del nombre', number_format($sim, 2), ''],
        ]);

        if (! $reserva->fecha_llegada->isSameDay($estancia->checkin_fecha)) {
            $dias = abs($reserva->fecha_llegada->diffInDays($estancia->checkin_fecha));
            $this->warn("Ojo: la llegada de la reserva y el check-in no son el mismo día ({$dias} días de diferencia).");
        }
        if ($sim < 0.5) {
            $this->warn('Ojo: los nombres se parecen poco. Revisa que sea la misma persona.');
        }

        if (! $this->option('aplicar')) {
            $this->info('Simulación: nada cambió. Repite con --aplicar para vincularlas.');
            return self::SUCCESS;
        }

        $lifecycle->vincularHistorico($reserva, $estancia, 'Vinculada a mano: el emparejado automático no la encontró');

        $reserva->refresh();
        $this->info("Reserva #{$reserva->id} → «{$reserva->estadoEnum()->label()}», vinculada a la estancia #{$estancia->id}.");
        $this->line('Abonos: ' . $reserva->abonos->map(fn ($a) => 'S/ ' . number_format($a->monto, 2) . ' → ' . ($a->destinoLabel() ?? 'sin destino'))->join(' · '));

        return self::SUCCESS;
    }
}
