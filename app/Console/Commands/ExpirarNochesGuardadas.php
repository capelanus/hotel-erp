<?php

namespace App\Console\Commands;

use App\Models\NocheGuardada;
use App\Services\NochesGuardadas;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ExpirarNochesGuardadas extends Command
{
    protected $signature = 'noches:expirar {--seco : Solo lista, no cambia nada}';
    protected $description = 'Marca como vencidas las noches guardadas que pasaron su fecha límite';

    public function handle(NochesGuardadas $servicio): int
    {
        $hoy  = Carbon::today('America/Lima');
        $seco = (bool) $this->option('seco');

        $candidatas = NocheGuardada::where('empresa_id', 1)
            ->disponibles()
            ->whereDate('vence_at', '<', $hoy->toDateString())
            ->orderBy('vence_at')
            ->get();

        if ($candidatas->isEmpty()) {
            $this->info('Sin noches guardadas vencidas.');
            $this->avisarPorVencer();
            return self::SUCCESS;
        }

        $this->table(
            ['#', 'Huésped', 'Noches', 'Monto', 'Venció'],
            $candidatas->map(fn (NocheGuardada $n) => [
                $n->id,
                $n->nombre_huesped,
                $n->noches,
                'S/ ' . number_format((float) $n->monto, 2),
                $n->vence_at->format('d/m/Y'),
            ])->all()
        );

        if ($seco) {
            $this->warn('Simulación: ' . $candidatas->count() . ' se marcarían como vencidas. Usa el comando sin --seco para aplicar.');
            return self::SUCCESS;
        }

        $n = $servicio->expirarVencidas($hoy);
        $this->info("{$n} noche(s) guardada(s) marcadas como vencidas.");
        $this->avisarPorVencer();

        return self::SUCCESS;
    }

    /** Las que caducan pronto no se tocan, pero conviene verlas en el log. */
    private function avisarPorVencer(): void
    {
        $proximas = NocheGuardada::where('empresa_id', 1)->porVencer()->orderBy('vence_at')->get();

        if ($proximas->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->warn('Caducan en los próximos ' . NocheGuardada::DIAS_AVISO . ' días:');
        foreach ($proximas as $n) {
            $this->line(sprintf(
                '  #%d %s · S/ %s · vence %s (%d d)',
                $n->id,
                $n->nombre_huesped,
                number_format((float) $n->monto, 2),
                $n->vence_at->format('d/m/Y'),
                $n->diasRestantes()
            ));
        }
    }
}
