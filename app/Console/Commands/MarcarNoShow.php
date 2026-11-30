<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarcarNoShow extends Command
{
    protected $signature = 'reservas:no-show {--seco : Solo lista, no cambia nada}';
    protected $description = 'Marca como no-show las reservas activas cuya llegada pasó hace más de N horas sin check-in';

    public function handle(ReservaLifecycle $lifecycle): int
    {
        $horas = Ajuste::horasNoShow();
        $ahora = Carbon::now('America/Lima');
        $seco  = (bool) $this->option('seco');

        $candidatas = Reserva::where('empresa_id', 1)
            ->activas()
            ->whereNull('estancia_id')
            ->whereDate('fecha_llegada', '<=', $ahora->toDateString())
            ->orderBy('fecha_llegada')
            ->get()
            ->filter(fn (Reserva $r) => $r->llegada_at->copy()->addHours($horas)->lte($ahora));

        if ($candidatas->isEmpty()) {
            $this->info("Sin reservas para marcar como no-show ({$horas} h de tolerancia).");
            return self::SUCCESS;
        }

        $motivo = "Automático: sin check-in {$horas} h después de la llegada";
        $n = 0;
        foreach ($candidatas as $reserva) {
            $linea = sprintf('#%d %s · llegada %s %s · %s', $reserva->id, $reserva->nombre_huesped,
                $reserva->fecha_llegada->format('d/m/Y'), substr((string) $reserva->hora_llegada, 0, 5), $reserva->estadoEnum()->label());
            if ($seco) {
                $this->line("[simulación] {$linea}");
                continue;
            }
            $lifecycle->marcarNoShow($reserva, null, $motivo);
            $this->line("no-show → {$linea}");
            $n++;
        }

        $this->info($seco ? "Simulación: {$candidatas->count()} reservas pasarían a no-show." : "{$n} reservas marcadas como no-show.");

        return self::SUCCESS;
    }
}
