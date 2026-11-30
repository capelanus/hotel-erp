<?php

namespace App\Services;

use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Construye la rejilla del calendario de ocupación: una fila por habitación
 * con sus estancias, más las reservas activas (en la fila de su habitación
 * si ya está asignada, o en filas "Sin asignar" por tipo si no).
 *
 * Toda la lógica de solapes y colspan vive aquí (y no en el Blade) para
 * poder probarla: ver tests/Feature/Reservas/CalendarioOcupacionTest.php.
 */
class CalendarioOcupacion
{
    private const EMPRESA = 1;

    private const ESTADOS_ESTANCIA = ['ocupada', 'pendiente', 'confirmada', 'finalizada'];

    private const COLOR_ESTANCIA = [
        'walkin'         => ['bg' => '#d6f0e2', 'border' => '#3E7155', 'text' => '#1e5c38'],
        'noche_completa' => ['bg' => '#d6f0e2', 'border' => '#3E7155', 'text' => '#1e5c38'],
        'cambio_hab'     => ['bg' => '#d6f0e2', 'border' => '#3E7155', 'text' => '#1e5c38'],
        'booking'        => ['bg' => '#d4e6f7', 'border' => '#2D5F8A', 'text' => '#1a3d6e'],
        'taxi'           => ['bg' => '#fce4ec', 'border' => '#A6375A', 'text' => '#8c2240'],
        'horas'          => ['bg' => '#fef4cc', 'border' => '#A07820', 'text' => '#7a5800'],
    ];

    private ?int $indiceHoy = null;

    public function __construct(
        private ReservaSeguimientoService $seguimiento,
        private TarifarioService $tarifario,
    ) {
    }

    /**
     * @return array{dias:array<int,Carbon>, filas:array<int,array>, hoy_index:?int}
     */
    public function construir(Carbon $desde, Carbon $hasta): array
    {
        $desde = $desde->copy()->startOfDay();
        $hasta = $hasta->copy()->startOfDay();

        $dias   = [];
        $indice = [];
        $d = $desde->copy();
        while ($d->lte($hasta)) {
            $indice[$d->toDateString()] = count($dias);
            $dias[] = $d->copy();
            $d->addDay();
        }

        $this->indiceHoy = $indice[Carbon::today('America/Lima')->toDateString()] ?? null;

        $habitaciones = Habitacion::where('empresa_id', self::EMPRESA)
            ->orderBy('orden')->orderBy('numero')->get();

        $estancias = Estancia::with('cliente')
            ->where('empresa_id', self::EMPRESA)
            ->whereIn('estado', self::ESTADOS_ESTANCIA)
            ->whereDate('checkin_fecha', '<=', $hasta->toDateString())
            ->whereDate('checkout_fecha', '>=', $desde->toDateString())
            ->get()
            ->groupBy('habitacion_id');

        $reservas       = $this->seguimiento->paraCalendario($desde, $hasta);
        $reservasPorHab = $reservas->whereNotNull('habitacion_id')->groupBy('habitacion_id');
        $reservasSinHab = $reservas->whereNull('habitacion_id');

        $filas = [];

        foreach ($habitaciones as $hab) {
            $filas[] = [
                'clase'     => 'habitacion',
                'label'     => $hab->numero,
                'sublabel'  => $this->labelTipo($hab->tipo),
                'segmentos' => $this->segmentosHabitacion(
                    ($estancias->get($hab->id) ?? collect())->sortBy('checkin_fecha')->values(),
                    ($reservasPorHab->get($hab->id) ?? collect()),
                    $indice,
                    count($dias)
                ),
            ];
        }

        foreach ($this->filasSinAsignar($reservasSinHab, $indice, count($dias)) as $fila) {
            $filas[] = $fila;
        }

        return [
            'dias'      => $dias,
            'filas'     => $filas,
            'hoy_index' => $this->indiceHoy,
        ];
    }

    /** Las reservas no se pintan sobre días ya pasados. */
    private function primerDiaDeReservas(): int
    {
        return max(0, $this->indiceHoy ?? 0);
    }

    /* ── Filas de habitación ────────────────────────────────────── */

    private function segmentosHabitacion(Collection $estancias, Collection $reservas, array $indice, int $totalDias): array
    {
        $ocupado   = [];
        $segmentos = [];

        $noches = $estancias->filter(fn ($e) => $e->tipo_llegada !== 'horas');
        $horas  = $estancias->filter(fn ($e) => $e->tipo_llegada === 'horas');

        // Las estancias por horas de cada día, para prefijar el importe.
        $horasPorDia = [];
        foreach ($horas as $h) {
            $idx = $indice[$this->fecha($h, 'checkin_fecha')] ?? null;
            if ($idx !== null) {
                $horasPorDia[$idx][] = $h;
            }
        }

        // 1) Noches y estancias de varios días.
        foreach ($noches as $e) {
            $dias = $this->diasCubiertos($e, $indice, $totalDias);
            foreach ($this->runsLibres($dias, $ocupado) as $run) {
                $prefijo = '';
                if (! empty($horasPorDia[$run[0]])) {
                    $prefijo = collect($horasPorDia[$run[0]])
                        ->map(fn ($h) => number_format($h->monto_cancelado ?? 0, 0))->join(' + ') . ' + ';
                    unset($horasPorDia[$run[0]]);
                }
                $segmentos[] = $this->segmentoEstancia($e, $run, $prefijo);
            }
        }

        // 2) Estancias por horas en días sin noche.
        foreach ($horasPorDia as $idx => $lista) {
            if (isset($ocupado[$idx])) {
                continue;
            }
            $ocupado[$idx] = true;
            $primera = $lista[0];
            $color   = self::COLOR_ESTANCIA['horas'];
            $segmentos[] = [
                'offset'  => $idx,
                'span'    => 1,
                'clase'   => 'estancia',
                'label'   => collect($lista)->map(fn ($h) => number_format($h->monto_cancelado ?? 0, 0))->join(' + '),
                'sub'     => null,
                'title'   => 'Por horas · ' . collect($lista)->map(fn ($h) => ($h->cliente->nombre ?? '—'))->join(' · '),
                'url'     => route('estancias.detalle', $primera->id),
                'bg'      => $color['bg'],
                'border'  => $color['border'],
                'text'    => $color['text'],
                'opacity' => $primera->estado === 'finalizada' ? '0.45' : '1',
                'dashed'  => false,
            ];
        }

        // 3) Reservas ya asignadas a esta habitación, en los días que queden libres.
        foreach ($reservas as $r) {
            $dias = $this->diasReserva($r, $indice, $totalDias);
            foreach ($this->runsLibres($dias, $ocupado) as $run) {
                $segmentos[] = $this->segmentoReserva($r, $run);
            }
        }

        usort($segmentos, fn ($a, $b) => $a['offset'] <=> $b['offset']);

        return $segmentos;
    }

    /* ── Filas "Sin asignar" ────────────────────────────────────── */

    private function filasSinAsignar(Collection $reservas, array $indice, int $totalDias): array
    {
        $filas = [];

        foreach ($reservas->groupBy(fn ($r) => $r->tipo_habitacion ?: 'sin_tipo') as $tipo => $lista) {
            /** @var array<int, array{ocupado:array, segmentos:array}> $carriles */
            $carriles = [];

            foreach ($lista->sortBy([['fecha_llegada', 'asc'], ['hora_llegada', 'asc']]) as $r) {
                $dias = $this->diasReserva($r, $indice, $totalDias);
                if (! $dias) {
                    continue;
                }

                // Primer carril donde la reserva entra completa.
                $destino = null;
                foreach ($carriles as $i => $carril) {
                    if (! array_intersect_key(array_flip($dias), $carril['ocupado'])) {
                        $destino = $i;
                        break;
                    }
                }
                if ($destino === null) {
                    $carriles[] = ['ocupado' => [], 'segmentos' => []];
                    $destino = count($carriles) - 1;
                }

                foreach ($this->runsLibres($dias, $carriles[$destino]['ocupado']) as $run) {
                    $carriles[$destino]['segmentos'][] = $this->segmentoReserva($r, $run);
                }
            }

            foreach ($carriles as $i => $carril) {
                usort($carril['segmentos'], fn ($a, $b) => $a['offset'] <=> $b['offset']);
                $filas[] = [
                    'clase'     => 'sin_asignar',
                    'label'     => 'Sin asig.',
                    'sublabel'  => $this->labelTipo($tipo) . (count($carriles) > 1 ? ' (' . ($i + 1) . ')' : ''),
                    'segmentos' => $carril['segmentos'],
                ];
            }
        }

        return $filas;
    }

    /* ── Helpers ────────────────────────────────────────────────── */

    /** Índices de días que cubre una estancia (checkout excluido, salvo mismo día). */
    private function diasCubiertos(Estancia $e, array $indice, int $totalDias): array
    {
        $ci = Carbon::parse($this->fecha($e, 'checkin_fecha'))->startOfDay();
        $co = Carbon::parse($this->fecha($e, 'checkout_fecha'))->startOfDay();
        $fin = $ci->eq($co) ? $ci->copy() : $co->copy()->subDay();

        return $this->rangoAIndices($ci, $fin, $indice, $totalDias);
    }

    /** Índices de días que ocupa una reserva (noche de salida excluida). */
    private function diasReserva(Reserva $r, array $indice, int $totalDias): array
    {
        $ini = $r->fecha_llegada->copy()->startOfDay();
        $fin = $ini->copy()->addDays(max(1, (int) $r->noches) - 1);

        $dias  = $this->rangoAIndices($ini, $fin, $indice, $totalDias);
        $desde = $this->primerDiaDeReservas();

        return array_values(array_filter($dias, fn ($i) => $i >= $desde));
    }

    private function rangoAIndices(Carbon $ini, Carbon $fin, array $indice, int $totalDias): array
    {
        $dias = [];
        $d = $ini->copy();
        while ($d->lte($fin)) {
            if (isset($indice[$d->toDateString()])) {
                $dias[] = $indice[$d->toDateString()];
            }
            $d->addDay();
        }
        sort($dias);

        return array_values(array_filter($dias, fn ($i) => $i >= 0 && $i < $totalDias));
    }

    /**
     * Parte una lista de días en tramos contiguos que estén libres, y los
     * marca como ocupados. Así dos estancias solapadas (dato sucio) no
     * pintan celdas encima de la otra.
     *
     * @param  array<int,int>  $dias
     * @param  array<int,bool> $ocupado
     * @return array<int, array{0:int,1:int}> [inicio, span]
     */
    private function runsLibres(array $dias, array &$ocupado): array
    {
        $runs = [];
        $inicio = null;
        $anterior = null;

        foreach ($dias as $idx) {
            if (isset($ocupado[$idx])) {
                if ($inicio !== null) {
                    $runs[] = [$inicio, $anterior - $inicio + 1];
                    $inicio = null;
                }
                continue;
            }
            $ocupado[$idx] = true;
            if ($inicio === null) {
                $inicio = $idx;
            } elseif ($idx !== $anterior + 1) {
                $runs[] = [$inicio, $anterior - $inicio + 1];
                $inicio = $idx;
            }
            $anterior = $idx;
        }
        if ($inicio !== null) {
            $runs[] = [$inicio, $anterior - $inicio + 1];
        }

        return $runs;
    }

    private function segmentoEstancia(Estancia $e, array $run, string $prefijo = ''): array
    {
        $color   = self::COLOR_ESTANCIA[$e->tipo_llegada] ?? ['bg' => '#f3f4f6', 'border' => '#d1d5db', 'text' => '#111827'];
        $nombre  = $e->cliente->nombre ?? '—';
        $ci      = Carbon::parse($this->fecha($e, 'checkin_fecha'));
        $co      = Carbon::parse($this->fecha($e, 'checkout_fecha'));

        return [
            'offset'  => $run[0],
            'span'    => $run[1],
            'clase'   => 'estancia',
            'label'   => $prefijo . $this->nombreCorto($nombre),
            'sub'     => $ci->format('d/m') . ' → ' . $co->format('d/m'),
            'title'   => $nombre . ' · ' . $ci->format('d/m/Y') . ' → ' . $co->format('d/m/Y'),
            'url'     => route('estancias.detalle', $e->id),
            'bg'      => $color['bg'],
            'border'  => $color['border'],
            'text'    => $color['text'],
            'opacity' => $e->estado === 'finalizada' ? '0.45' : '1',
            'dashed'  => false,
        ];
    }

    private function segmentoReserva(Reserva $r, array $run): array
    {
        $color    = $r->estadoEnum()->color();
        $porPagar = $r->por_pagar;
        $abonado  = $r->total_abonado;

        $avisos = [];
        if ($abonado <= 0) {
            $avisos[] = 'sin adelanto';
        }
        if (! $r->habitacion_id) {
            $avisos[] = 'sin habitación';
        }

        return [
            'offset'  => $run[0],
            'span'    => $run[1],
            'clase'   => 'reserva',
            'label'   => $this->nombreCorto($r->nombre_huesped),
            'sub'     => $r->estadoEnum()->labelCorto() . ($avisos ? ' · ' . implode(' · ', $avisos) : ''),
            'title'   => sprintf(
                'Reserva #%d · %s · %s %s · %d noche%s · %s · abonado S/ %s de S/ %s',
                $r->id,
                $r->nombre_huesped,
                $r->fecha_llegada->format('d/m/Y'),
                substr((string) $r->hora_llegada, 0, 5),
                $r->noches,
                $r->noches == 1 ? '' : 's',
                $r->estadoEnum()->label(),
                number_format($abonado, 2),
                number_format((float) $r->total, 2)
            ),
            'url'     => route('reservas.show', $r->id),
            'bg'      => $color['bg'],
            'border'  => $color['b'],
            'text'    => $color['c'],
            'opacity' => $porPagar > 0 && $abonado <= 0 ? '0.8' : '1',
            'dashed'  => true,
        ];
    }

    private function nombreCorto(?string $nombre): string
    {
        $partes = preg_split('/\s+/', strtoupper(trim((string) $nombre)));
        return implode(' ', array_slice(array_filter($partes), 0, 2)) ?: '—';
    }

    private function labelTipo(?string $tipo): string
    {
        if (! $tipo || $tipo === 'sin_tipo') {
            return 'Sin tipo';
        }
        return $this->tarifario->tiposMeta[$tipo]['label']
            ?? ucfirst(str_replace('_', ' ', $tipo));
    }

    /** Fecha cruda de la columna, sin que el cast la convierta. */
    private function fecha(Estancia $e, string $columna): string
    {
        return (string) $e->getRawOriginal($columna);
    }
}
