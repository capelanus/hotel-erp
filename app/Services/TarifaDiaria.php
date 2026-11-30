<?php

namespace App\Services;

use App\Models\Historial;
use App\Models\TarifaDia;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Precios por noche y tipo de habitación: temporadas altas y bajas.
 *
 * Regla única para todo el ERP (web, recepción, check-in, calendario):
 *   - Si una noche tiene precio propio, esa noche se cobra exactamente ese
 *     precio, sea la primera noche de la estadía o no. No se le suma encima
 *     el recargo de primera noche: quien fija «el 31 vale 150» espera que el
 *     huésped que llega el 31 pague 150.
 *   - Si no lo tiene, vale la tarifa base que ya usaba cada canal: la que le
 *     pasa quien llama (la web y recepción no usan la misma, por eso no se
 *     decide aquí).
 *
 * Solo se guardan las excepciones (tabla tarifas_dia): un día vuelve a la
 * tarifa base borrando su fila.
 */
class TarifaDiaria
{
    private const EMPRESA = 1;

    public const PRECIO_MIN = 1;
    public const PRECIO_MAX = 2000;

    /** Un bloque de más de un año casi seguro es un error de fecha. */
    public const BLOQUE_MAX_DIAS = 366;

    public function __construct(private TarifarioService $tarifario)
    {
    }

    /**
     * Precios de temporada entre dos fechas (ambas incluidas).
     *
     * @return array<string, array<string, float>>  [tipo => [Y-m-d => precio]]
     */
    public function precios(Carbon $desde, Carbon $hasta): array
    {
        $mapa = [];

        TarifaDia::where('empresa_id', self::EMPRESA)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['tipo', 'fecha', 'precio'])
            ->each(function (TarifaDia $t) use (&$mapa) {
                $mapa[$t->tipo][$t->fecha->toDateString()] = (float) $t->precio;
            });

        return $mapa;
    }

    /**
     * Precio noche a noche de una estadía.
     *
     * @param  float       $precioNoche    tarifa base por noche del canal
     * @param  float|null  $precioPrimera  recargo de primera noche del canal (null = sin recargo)
     * @return array{noches: list<array{fecha: string, precio: float, temporada: bool}>, total: float, con_temporada: bool}
     */
    public function cotizar(string $tipo, Carbon $llegada, int $noches, float $precioNoche, ?float $precioPrimera): array
    {
        $noches   = max(1, $noches);
        $llegada  = $llegada->copy()->startOfDay();
        $temporada = $this->precios($llegada, $llegada->copy()->addDays($noches - 1))[$tipo] ?? [];

        $detalle = [];
        for ($i = 0; $i < $noches; $i++) {
            $fecha = $llegada->copy()->addDays($i)->toDateString();

            if (isset($temporada[$fecha])) {
                $detalle[] = ['fecha' => $fecha, 'precio' => $temporada[$fecha], 'temporada' => true];
                continue;
            }

            $base = ($i === 0 && $precioPrimera !== null) ? $precioPrimera : $precioNoche;
            $detalle[] = ['fecha' => $fecha, 'precio' => (float) $base, 'temporada' => false];
        }

        return [
            'noches'        => $detalle,
            'total'         => round(array_sum(array_column($detalle, 'precio')), 2),
            'con_temporada' => $temporada !== [],
        ];
    }

    /** Fija (o, con precio null, quita) el precio de un día para un tipo. */
    public function fijar(string $tipo, Carbon $fecha, ?float $precio, ?Usuario $por = null): void
    {
        $this->aplicar([$tipo], [$fecha->copy()->startOfDay()], $precio, $por);

        Historial::log('tarifa_editada', sprintf(
            '%s · %s: %s',
            $this->label($tipo), $fecha->format('d/m/Y'),
            $precio === null ? 'vuelve a la tarifa base' : 'S/ ' . number_format($precio, 2)
        ), 'TarifaDia', null);
    }

    /**
     * Fija o quita el precio en un rango, para uno o varios tipos.
     *
     * @param  list<string>    $tipos
     * @param  list<int>|null  $diasSemana  0 = domingo … 6 = sábado; null = todos
     * @return int  celdas tipo-día afectadas
     */
    public function fijarBloque(array $tipos, Carbon $desde, Carbon $hasta, ?array $diasSemana, ?float $precio, ?Usuario $por = null): int
    {
        $fechas = [];
        for ($d = $desde->copy()->startOfDay(); $d->lte($hasta); $d->addDay()) {
            if ($diasSemana === null || in_array($d->dayOfWeek, $diasSemana, true)) {
                $fechas[] = $d->copy();
            }
        }

        $this->aplicar($tipos, $fechas, $precio, $por);

        $nombresDias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
        Historial::log('tarifa_editada', sprintf(
            '%s · del %s al %s%s: %s',
            implode(', ', array_map(fn ($t) => $this->label($t), $tipos)),
            $desde->format('d/m/Y'), $hasta->format('d/m/Y'),
            $diasSemana === null ? '' : ' (' . implode(', ', array_map(fn ($n) => $nombresDias[$n], $diasSemana)) . ')',
            $precio === null ? 'vuelve a la tarifa base' : 'S/ ' . number_format($precio, 2)
        ), 'TarifaDia', null);

        return count($fechas) * count($tipos);
    }

    /** @param list<string> $tipos  @param list<Carbon> $fechas */
    private function aplicar(array $tipos, array $fechas, ?float $precio, ?Usuario $por): void
    {
        if ($fechas === []) {
            return;
        }

        DB::transaction(function () use ($tipos, $fechas, $precio, $por) {
            $dias = array_map(fn (Carbon $f) => $f->toDateString(), $fechas);

            if ($precio === null) {
                TarifaDia::where('empresa_id', self::EMPRESA)
                    ->whereIn('tipo', $tipos)
                    ->whereIn('fecha', $dias)
                    ->delete();
                return;
            }

            $ahora = now();
            $filas = [];
            foreach ($tipos as $tipo) {
                foreach ($dias as $dia) {
                    $filas[] = [
                        'empresa_id' => self::EMPRESA, 'tipo' => $tipo, 'fecha' => $dia,
                        'precio' => round($precio, 2), 'actualizado_por_id' => $por?->id,
                        'created_at' => $ahora, 'updated_at' => $ahora,
                    ];
                }
            }

            TarifaDia::upsert($filas, ['empresa_id', 'tipo', 'fecha'], ['precio', 'actualizado_por_id', 'updated_at']);
        });
    }

    private function label(string $tipo): string
    {
        return $this->tarifario->tiposMeta[$tipo]['label'] ?? $tipo;
    }
}
