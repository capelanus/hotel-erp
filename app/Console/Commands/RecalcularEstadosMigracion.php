<?php

namespace App\Console\Commands;

use App\Models\MigRegistroHuesped;
use Illuminate\Console\Command;

/**
 * Job horario (§8): recalcula PENDIENTE → POR_VENCER → VENCIDO según el SLA
 * configurado. No toca estados finales/manuales (ENVIADO, NO_APLICA, ANULADO)
 * ni registros con sla_pausado (p.ej. por caída del portal de Migraciones).
 */
class RecalcularEstadosMigracion extends Command
{
    protected $signature = 'migraciones:recalcular-estados';
    protected $description = 'Recalcula PENDIENTE/POR_VENCER/VENCIDO de los registros migratorios según el SLA';

    public function handle(): int
    {
        $registros = MigRegistroHuesped::whereIn('estado', MigRegistroHuesped::ESTADOS_AUTOMATICOS)
            ->where('sla_pausado', false)
            ->get(['id', 'estado', 'created_at', 'sla_pausado']);

        $cambios = ['POR_VENCER' => 0, 'VENCIDO' => 0];

        foreach ($registros as $r) {
            $nuevo = $r->estadoCalculado();
            if ($nuevo !== $r->estado) {
                $r->update(['estado' => $nuevo]);
                $cambios[$nuevo] = ($cambios[$nuevo] ?? 0) + 1;
            }
        }

        $this->info("Revisados: {$registros->count()} · Nuevos POR_VENCER: {$cambios['POR_VENCER']} · Nuevos VENCIDO: {$cambios['VENCIDO']}");

        return self::SUCCESS;
    }
}
