<?php

namespace App\Console\Commands;

use App\Models\Estancia;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Pone al día el campo `noches` de las estancias donde no coincide con la
 * salida real. Las renovaciones movían checkout_fecha sin tocar noches, y de
 * ese campo dependen la disponibilidad y los conteos de ocupación.
 *
 * Es dato derivado (salida − entrada), así que recalcularlo no inventa nada.
 * Las estancias por horas se dejan como están: su `noches` no representa noches.
 */
class RecalcularNochesEstancias extends Command
{
    protected $signature = 'estancias:recalcular-noches {--aplicar : Escribe los cambios (por defecto solo informa)}';
    protected $description = 'Corrige el campo noches de las estancias cuya salida real no coincide (renovaciones)';

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $filas   = [];
        $activasCorregidas = 0;

        foreach (Estancia::with('habitacion')->orderBy('id')->get() as $e) {
            if ($e->tipo_llegada === 'horas') {
                continue;
            }

            $ini = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
            $fin = Carbon::parse($e->getRawOriginal('checkout_fecha'))->startOfDay();

            if ($fin->lte($ini)) {
                continue;
            }

            // diffInDays devuelve float en Carbon 3: sin castear, la comparación
            // estricta de abajo nunca coincide y marcaría todas las estancias.
            $reales = (int) $ini->diffInDays($fin);
            if ((int) $e->noches === $reales) {
                continue;
            }

            $filas[] = [
                $e->id,
                $e->habitacion->numero ?? '?',
                $ini->format('d/m/y'),
                $fin->format('d/m/y'),
                $e->noches ?? 'null',
                $reales,
                $e->estado,
            ];

            if ($e->estado === 'ocupada') {
                $activasCorregidas++;
            }

            if ($aplicar) {
                $e->updateQuietly(['noches' => $reales]);
            }
        }

        if (! $filas) {
            $this->info('Todas las estancias tienen el campo noches al día.');

            return self::SUCCESS;
        }

        $this->table(['#', 'hab', 'entrada', 'salida', 'noches', 'reales', 'estado'], array_slice($filas, -25));
        if (count($filas) > 25) {
            $this->line('… (se muestran las 25 últimas de ' . count($filas) . ')');
        }

        $this->info(($aplicar ? 'Corregidas ' : 'Se corregirían ') . count($filas)
            . ' estancias, de las cuales ' . $activasCorregidas . ' están activas ahora mismo.');

        if (! $aplicar) {
            $this->line('Repite con --aplicar para escribir los cambios.');
        }

        return self::SUCCESS;
    }
}
