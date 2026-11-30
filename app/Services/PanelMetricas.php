<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Models\AbonoReserva;
use App\Models\Estancia;
use App\Models\Gasto;
use App\Models\GastoHotel;
use App\Models\Habitacion;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\Venta;
use App\Support\Nombre;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Números del negocio para el panel gerencial. Vive aparte del controlador
 * para poder probar la aritmética (ver tests/Feature/Panel).
 *
 * Dos decisiones que atraviesan todo:
 *  - Un mes en curso se compara contra el MISMO rango de días del mes
 *    anterior (del 1 al 12 contra el 1 al 12), nunca contra el mes completo:
 *    comparar 12 días con 30 hacía parecer que el negocio caía siempre.
 *  - El dinero del periodo son los pagos de estancia más los abonos de
 *    reserva cobrados en esas fechas. Los pagos que solo copian un abono en
 *    la estancia quedan fuera por el scope de caja de Pago, así que nada se
 *    cuenta dos veces.
 */
class PanelMetricas
{
    private const EMPRESA = 1;

    /** Canales que no vienen de una reserva, sino de cómo llegó el huésped. */
    private const CANALES_ESTANCIA = [
        'walkin'         => 'Walk-in',
        'taxi'           => 'Taxi',
        'horas'          => 'Por horas',
        'booking'        => 'Booking (recepción)',
        'noche_completa' => 'Noche completa',
        'cambio_hab'     => 'Cambio de habitación',
    ];

    /**
     * Rango del mes pedido y su comparable del mes anterior.
     *
     * @return array{inicio:Carbon, fin:Carbon, dias:int, inicio_prev:Carbon, fin_prev:Carbon, dias_prev:int, parcial:bool}
     */
    public function rangos(Carbon $mes): array
    {
        $inicio  = $mes->copy()->startOfMonth();
        $esMesEnCurso = $inicio->isSameMonth(Carbon::now());

        $fin  = $esMesEnCurso ? Carbon::now()->endOfDay() : $inicio->copy()->endOfMonth();
        $dias = $esMesEnCurso ? (int) Carbon::now()->day : (int) $inicio->copy()->endOfMonth()->day;

        $inicioPrev = $inicio->copy()->subMonthNoOverflow()->startOfMonth();
        // Si el mes anterior es más corto (31 → 28), se recorta al que cabe.
        $diasPrev   = min($dias, (int) $inicioPrev->copy()->endOfMonth()->day);
        $finPrev    = $inicioPrev->copy()->addDays($diasPrev - 1)->endOfDay();

        return [
            'inicio' => $inicio, 'fin' => $fin, 'dias' => $dias,
            'inicio_prev' => $inicioPrev, 'fin_prev' => $finPrev, 'dias_prev' => $diasPrev,
            'parcial' => $esMesEnCurso,
        ];
    }

    /* ── Resumen comparable ─────────────────────────────────────── */

    public function resumen(Carbon $inicio, Carbon $fin, int $dias, int $habitaciones): array
    {
        $pagos  = $this->pagosDelPeriodo($inicio, $fin);
        $abonos = $this->abonosDelPeriodo($inicio, $fin);

        $hotel  = (float) $pagos->sum('monto') + (float) $abonos->sum('monto');
        $tienda = (float) Venta::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])->sum('total');

        $gastosOp = (float) Gasto::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])->sum('monto');
        $gastosHotel = (float) GastoHotel::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])->sum('monto');

        $checkins       = $this->estanciasCreadas($inicio, $fin);
        $checkinsHoras  = $checkins->where('tipo_llegada', 'horas')->count();
        $checkinsNoches = $checkins->count() - $checkinsHoras;

        $roomNights = $this->nochesVendidas($inicio, $fin);
        $capacidad  = max(1, $habitaciones) * max(1, $dias);

        // Alojamiento = todo menos lo cobrado en estancias por horas
        $idsHoras       = $this->estanciasPorHoras($inicio, $fin);
        $ingresoHoras   = (float) $pagos->whereIn('estancia_id', $idsHoras)->sum('monto');
        $ingresoNoches  = $hotel - $ingresoHoras;

        return [
            'ingresos'        => $hotel + $tienda,
            'hotel'           => $hotel,
            'tienda'          => $tienda,
            'gastos'          => $gastosOp + $gastosHotel,
            'gastos_op'       => $gastosOp,
            'gastos_hotel'    => $gastosHotel,
            'utilidad'        => ($hotel + $tienda) - ($gastosOp + $gastosHotel),
            'ocupacion'       => min(100, round($roomNights / $capacidad * 100, 1)),
            'room_nights'     => $roomNights,
            'capacidad'       => $capacidad,
            'checkins'        => $checkins->count(),
            'checkins_noches' => $checkinsNoches,
            'checkins_horas'  => $checkinsHoras,
            'ingreso_horas'   => $ingresoHoras,
            'ingreso_noches'  => $ingresoNoches,
            'ticket'          => $checkinsNoches > 0 ? $hotel / $checkinsNoches : 0.0,
            // ADR: lo que se cobró por noche vendida. RevPAR: por noche disponible.
            'adr'             => $roomNights > 0 ? $ingresoNoches / $roomNights : 0.0,
            'revpar'          => $ingresoNoches / $capacidad,
        ];
    }

    /* ── Ocupación ──────────────────────────────────────────────── */

    /** Clave de inventario: la 307 (ventana a la calle) se vende aparte de las estándar. */
    public static function claveTipo(?\App\Models\Habitacion $h): string
    {
        return $h ? ($h->ventana_calle ? 'ventana_calle' : ($h->tipo ?: 'sin_definir')) : 'sin_definir';
    }

    /** @return array<string,int> habitaciones por tipo */
    public function inventarioPorTipo(): array
    {
        return \App\Models\Habitacion::where('empresa_id', self::EMPRESA)->get()
            ->groupBy(fn ($h) => self::claveTipo($h))->map->count()->all();
    }

    /**
     * Habitaciones ocupadas cada noche del rango (sin las estadías por horas).
     * Una estancia ocupa la noche del día D si entró ese día o antes y sale después.
     *
     * @return array<string, array{total:int, tipos:array<string,int>}> por fecha Y-m-d
     */
    public function ocupacionDiaria(Carbon $inicio, Carbon $fin): array
    {
        $limIni = $inicio->copy()->startOfDay();
        $limFin = $fin->copy()->startOfDay()->addDay();

        $dias = [];
        for ($d = $limIni->copy(); $d->lt($limFin); $d->addDay()) {
            $dias[$d->toDateString()] = ['total' => 0, 'tipos' => []];
        }

        $estancias = Estancia::with('habitacion')
            ->where('empresa_id', self::EMPRESA)
            ->where('tipo_llegada', '!=', 'horas')
            ->whereDate('checkin_fecha', '<', $limFin)
            ->whereDate('checkout_fecha', '>=', $limIni)
            ->get();

        foreach ($estancias as $e) {
            $ci = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
            $co = Carbon::parse($e->getRawOriginal('checkout_fecha'))->startOfDay();
            if ($co->lte($ci)) {
                $co = $ci->copy()->addDays(max(1, (int) $e->noches));
            }
            $tipo  = self::claveTipo($e->habitacion);
            $desde = $ci->greaterThan($limIni) ? $ci->copy() : $limIni->copy();
            $hasta = $co->lessThan($limFin) ? $co : $limFin;
            for ($d = $desde; $d->lt($hasta); $d->addDay()) {
                $k = $d->toDateString();
                $dias[$k]['total']++;
                $dias[$k]['tipos'][$tipo] = ($dias[$k]['tipos'][$tipo] ?? 0) + 1;
            }
        }

        return $dias;
    }

    /**
     * Todo lo que el panel dibuja sobre ocupación: serie diaria del rango y de
     * su comparable, promedio por día de la semana y ocupación por tipo.
     */
    public function ocupacion(array $rangos, int $habitaciones): array
    {
        $habitaciones = max(1, $habitaciones);
        $pct = fn (int $n, int $cap) => $cap > 0 ? min(100, round($n / $cap * 100, 1)) : 0.0;

        $act  = $this->ocupacionDiaria($rangos['inicio'], $rangos['fin']);
        $prev = $this->ocupacionDiaria($rangos['inicio_prev'], $rangos['fin_prev']);

        $serie = fn (array $dias) => collect($dias)->map(fn ($v, $f) => [
            'fecha' => $f, 'dia' => (int) substr($f, 8, 2), 'dow' => Carbon::parse($f)->dayOfWeekIso,
            'ocupadas' => $v['total'], 'pct' => $pct($v['total'], $habitaciones),
        ])->values()->all();

        $porDow = function (array $dias) use ($pct, $habitaciones) {
            $out = [];
            for ($i = 1; $i <= 7; $i++) {
                $del = collect($dias)->filter(fn ($v, $f) => Carbon::parse($f)->dayOfWeekIso === $i);
                $out[$i] = ['dias' => $del->count(), 'pct' => $del->count()
                    ? $pct((int) $del->sum('total'), $habitaciones * $del->count()) : null];
            }
            return $out;
        };

        // El día de la semana necesita varias semanas para decir algo: con un
        // mes recién empezado saldrían 4 días. Se usan las últimas 8 semanas
        // hasta el fin del rango, contra las 8 anteriores.
        $finDow   = $rangos['fin']->copy()->startOfDay();
        $dow8     = $this->ocupacionDiaria($finDow->copy()->subDays(55), $finDow);
        $dow8Prev = $this->ocupacionDiaria($finDow->copy()->subDays(111), $finDow->copy()->subDays(56));

        $inventario = $this->inventarioPorTipo();
        $porTipo = [];
        foreach ($inventario as $tipo => $cuartos) {
            $nAct  = (int) collect($act)->sum(fn ($v) => $v['tipos'][$tipo] ?? 0);
            $nPrev = (int) collect($prev)->sum(fn ($v) => $v['tipos'][$tipo] ?? 0);
            $porTipo[$tipo] = [
                'cuartos'  => $cuartos,
                'noches'   => $nAct,
                'capacidad'=> $cuartos * count($act),
                'pct'      => $pct($nAct, $cuartos * count($act)),
                'pct_prev' => $pct($nPrev, $cuartos * max(1, count($prev))),
            ];
        }
        uasort($porTipo, fn ($a, $b) => $b['pct'] <=> $a['pct']);

        return [
            'serie'      => $serie($act),
            'serie_prev' => $serie($prev),
            'dow'        => $porDow($dow8),
            'dow_prev'   => $porDow($dow8Prev),
            'por_tipo'   => $porTipo,
        ];
    }

    /** Noches promedio de las estadías (sin horas) que entraron en el rango. */
    public function estadiaPromedio(Carbon $inicio, Carbon $fin): float
    {
        $es = Estancia::where('empresa_id', self::EMPRESA)
            ->where('tipo_llegada', '!=', 'horas')
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['checkin_fecha', 'checkout_fecha', 'noches']);
        if ($es->isEmpty()) {
            return 0.0;
        }
        $noches = $es->sum(function ($e) {
            $ci = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
            $co = Carbon::parse($e->getRawOriginal('checkout_fecha'))->startOfDay();
            return max(1, $co->gt($ci) ? (int) $ci->diffInDays($co) : (int) $e->noches);
        });

        return round($noches / $es->count(), 2);
    }

    /**
     * Los últimos $meses meses (el pedido incluido), cada uno con su resumen.
     * El mes en curso va hasta hoy y lleva 'parcial' para avisarlo.
     *
     * @return array<int, array<string,mixed>>
     */
    public function serieMensual(Carbon $mes, int $meses, int $habitaciones): array
    {
        $out = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $m = $mes->copy()->startOfMonth()->subMonthsNoOverflow($i);
            $r = $this->rangos($m);
            $res = $this->resumen($r['inicio'], $r['fin'], $r['dias'], $habitaciones);
            if ($res['ingresos'] == 0 && $res['room_nights'] == 0 && $res['gastos'] == 0) {
                continue; // meses sin datos (antes de usar el sistema)
            }
            $out[] = $res + [
                'mes'      => $m->format('Y-m'),
                'label'    => ucfirst($m->locale('es')->isoFormat('MMM YY')),
                'parcial'  => $r['parcial'],
                'dias'     => $r['dias'],
                'estadia'  => $this->estadiaPromedio($r['inicio'], $r['fin']),
            ];
        }

        return $out;
    }

    /* ── Ingresos por canal ─────────────────────────────────────── */

    /**
     * Qué deja cada canal: estadías, ingreso, comisión pagada y neto. El canal
     * de una estancia es el origen de su reserva si vino de una, y si no, cómo
     * llegó el huésped (walk-in, taxi, horas).
     *
     * @return array<int, array{canal:string,label:string,estancias:int,ingresos:float,comision:float,neto:float,comision_por_estancia:float}>
     */
    public function porCanal(Carbon $inicio, Carbon $fin): array
    {
        $estancias = Estancia::with('reserva:id,origen')
            ->where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'reserva_id', 'tipo_llegada', 'comision_taxi']);

        $canalPorEstancia = [];
        $datos = [];

        foreach ($estancias as $e) {
            $canal = $this->canalDe($e);
            $canalPorEstancia[$e->id] = $canal;
            $datos[$canal] ??= ['estancias' => 0, 'ingresos' => 0.0, 'comision' => 0.0];
            $datos[$canal]['estancias']++;
            $datos[$canal]['comision'] += (float) ($e->comision_taxi ?? 0);
        }

        foreach ($this->pagosDelPeriodo($inicio, $fin) as $p) {
            $canal = $canalPorEstancia[$p->estancia_id] ?? 'sin_canal';
            $datos[$canal] ??= ['estancias' => 0, 'ingresos' => 0.0, 'comision' => 0.0];
            $datos[$canal]['ingresos'] += (float) $p->monto;
        }

        // Los adelantos de reserva se atribuyen al origen de la reserva.
        foreach ($this->abonosDelPeriodo($inicio, $fin) as $a) {
            $canal = $a->reserva?->origen ?: 'sin_canal';
            $datos[$canal] ??= ['estancias' => 0, 'ingresos' => 0.0, 'comision' => 0.0];
            $datos[$canal]['ingresos'] += (float) $a->monto;
        }

        $salida = [];
        foreach ($datos as $canal => $d) {
            $salida[] = [
                'canal'     => $canal,
                'label'     => $this->labelCanal($canal),
                'estancias' => $d['estancias'],
                'ingresos'  => round($d['ingresos'], 2),
                'comision'  => round($d['comision'], 2),
                'neto'      => round($d['ingresos'] - $d['comision'], 2),
                'comision_por_estancia' => $d['estancias'] > 0 ? round($d['comision'] / $d['estancias'], 2) : 0.0,
            ];
        }

        usort($salida, fn ($a, $b) => $b['ingresos'] <=> $a['ingresos']);

        return $salida;
    }

    /* ── KPIs de reservas ───────────────────────────────────────── */

    /**
     * @return array{totales:array, por_origen:array, por_recepcionista:array}
     */
    public function kpisReservas(Carbon $inicio, Carbon $fin): array
    {
        $reservas = Reserva::with(['abonos', 'atendidoPor:id,nombre'])
            ->where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get();

        return [
            'totales'           => $this->kpisDe($reservas),
            'por_origen'        => $reservas->groupBy(fn ($r) => $r->origen ?: 'sin_origen')
                ->map(fn ($g) => $this->kpisDe($g))
                ->sortByDesc('creadas')->all(),
            'por_recepcionista' => $reservas->whereNotNull('atendido_por_id')
                ->groupBy(fn ($r) => $r->atendidoPor?->nombre ?? '—')
                ->map(fn ($g) => $this->kpisDe($g))
                ->sortByDesc('creadas')->all(),
        ];
    }

    /** @param  Collection<int, Reserva>  $reservas */
    private function kpisDe(Collection $reservas): array
    {
        $total = $reservas->count();
        if ($total === 0) {
            return ['creadas' => 0, 'con_adelanto' => 0, 'pct_adelanto' => 0.0, 'llegaron' => 0,
                'pct_conversion' => 0.0, 'no_show' => 0, 'pct_no_show' => 0.0, 'canceladas' => 0,
                'pct_canceladas' => 0.0, 'anticipacion' => 0.0, 'ingreso_abonado' => 0.0];
        }

        $conAdelanto = $reservas->filter(fn (Reserva $r) => $r->total_abonado > 0)->count();
        $llegaron    = $reservas->where('estado', EstadoReserva::Llego->value)->count();
        $noShow      = $reservas->where('estado', EstadoReserva::NoShow->value)->count();
        $canceladas  = $reservas->whereIn('estado', EstadoReserva::cancelados())->count();

        // Anticipación: días entre que se creó la reserva y la llegada
        $anticipacion = $reservas->map(
            fn (Reserva $r) => max(0, $r->created_at->copy()->startOfDay()->diffInDays($r->fecha_llegada, false))
        )->avg();

        return [
            'creadas'         => $total,
            'con_adelanto'    => $conAdelanto,
            'pct_adelanto'    => round($conAdelanto / $total * 100, 1),
            'llegaron'        => $llegaron,
            'pct_conversion'  => round($llegaron / $total * 100, 1),
            'no_show'         => $noShow,
            'pct_no_show'     => round($noShow / $total * 100, 1),
            'canceladas'      => $canceladas,
            'pct_canceladas'  => round($canceladas / $total * 100, 1),
            'anticipacion'    => round((float) $anticipacion, 1),
            'ingreso_abonado' => round($reservas->sum(fn (Reserva $r) => $r->total_abonado), 2),
        ];
    }

    /* ── Tendencias mes a mes ───────────────────────────────────── */

    /**
     * Para cada mes de serieMensual(): qué dejó cada canal (neto de
     * comisiones) y cómo terminaron las reservas hechas ese mes.
     *
     * @param  array<int, array<string,mixed>>  $meses
     * @return array{canales: array<string,string>, meses: array<int, array<string,mixed>>}
     */
    public function tendencias(array $meses): array
    {
        $labels = [];
        $out = [];
        foreach ($meses as $m) {
            $r = $this->rangos(Carbon::createFromFormat('Y-m-d', $m['mes'] . '-01'));
            $canales = [];
            foreach ($this->porCanal($r['inicio'], $r['fin']) as $c) {
                if ($c['neto'] <= 0) {
                    continue;
                }
                $canales[$c['canal']] = $c['neto'];
                $labels[$c['canal']] = $c['label'];
            }
            $out[] = [
                'mes' => $m['mes'], 'label' => $m['label'], 'parcial' => $m['parcial'],
                'canales'  => $canales,
                'reservas' => $this->kpisReservas($r['inicio'], $r['fin'])['totales'],
            ];
        }

        return ['canales' => $labels, 'meses' => $out];
    }

    /* ── Huéspedes ──────────────────────────────────────────────── */

    /**
     * Quiénes vinieron en el rango: cuántos ya habían estado antes y de dónde
     * son. Se cuenta por persona (no por estadía) y solo a quien tiene un
     * documento real, porque sin documento no se puede saber si repite.
     *
     * @return array{personas:int, nuevos:int, repiten:int, pct_repiten:float, sin_documento:int, nacionalidades:array<string,int>}
     */
    public function huespedes(Carbon $inicio, Carbon $fin): array
    {
        $estancias = Estancia::with('cliente:id,numero_documento,nacionalidad')
            ->where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'cliente_id', 'created_at']);

        $valido = fn ($c) => $c && trim((string) $c->numero_documento) !== ''
            && ! preg_match('/^x+$/i', trim((string) $c->numero_documento));

        $conDoc = $estancias->filter(fn ($e) => $valido($e->cliente));
        $ids    = $conDoc->pluck('cliente_id')->unique()->values();

        $yaVinieron = $ids->isEmpty() ? collect() : Estancia::where('empresa_id', self::EMPRESA)
            ->whereIn('cliente_id', $ids)->where('created_at', '<', $inicio)
            ->distinct()->pluck('cliente_id');
        // También repite quien vino dos veces dentro del mismo rango.
        $dosVeces = $conDoc->groupBy('cliente_id')->filter(fn ($g) => $g->count() > 1)->keys();
        $repiten  = $yaVinieron->merge($dosVeces)->unique()->count();

        $nac = $conDoc->unique('cliente_id')
            ->groupBy(fn ($e) => trim((string) $e->cliente->nacionalidad) ?: 'Sin registrar')
            ->map->count()->sortDesc();
        $top = $nac->take(7);
        if ($nac->count() > 7) {
            $top['Otras'] = $nac->slice(7)->sum();
        }

        return [
            'personas'       => $ids->count(),
            'nuevos'         => $ids->count() - $repiten,
            'repiten'        => $repiten,
            'pct_repiten'    => $ids->count() ? round($repiten / $ids->count() * 100, 1) : 0.0,
            'sin_documento'  => $estancias->count() - $conDoc->count(),
            'nacionalidades' => $top->all(),
        ];
    }

    /* ── Cuadre de caja ─────────────────────────────────────────── */

    /**
     * Cierres de turno del rango por recepcionista: cuántos cuadraron, cuánto
     * sobró y cuánto faltó. Solo cuentan los cierres con conteo (los que
     * guardan lo esperado); los que cerró el sistema van aparte.
     *
     * @return array<int, array{nombre:string, turnos:int, cuadraron:int, sobrante:float, faltante:float, neto:float, sin_conteo:int}>
     */
    public function cuadresDeCaja(Carbon $inicio, Carbon $fin): array
    {
        $turnos = \App\Models\Turno::with('usuario:id,nombre,rol')
            ->where('estado', 'cerrado')
            ->whereBetween('inicio_turno', [$inicio, $fin])
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->get();

        return $turnos->groupBy('usuario_id')->map(function ($g) {
            $contados = $g->filter(fn ($t) => $t->cerrado_manual === true && $t->efectivo_esperado_cierre !== null);
            $difs = $contados->map(fn ($t) => round((float) $t->efectivo_anterior - (float) $t->efectivo_esperado_cierre, 2));

            return [
                'nombre'     => $g->first()->usuario?->nombre ?? '—',
                'turnos'     => $contados->count(),
                'cuadraron'  => $difs->filter(fn ($d) => abs($d) < 0.01)->count(),
                'sobrante'   => round($difs->filter(fn ($d) => $d > 0)->sum(), 2),
                'faltante'   => round(abs($difs->filter(fn ($d) => $d < 0)->sum()), 2),
                'neto'       => round($difs->sum(), 2),
                'sin_conteo' => $g->filter(fn ($t) => $t->cerrado_manual === false)->count(),
            ];
        })->filter(fn ($r) => $r['turnos'] > 0 || $r['sin_conteo'] > 0)
          ->sortByDesc('turnos')->values()->all();
    }

    /* ── Calidad de datos ───────────────────────────────────────── */

    /**
     * Check-ins por noche que quedaron sin documento o con un nombre que no
     * sirve para el registro de Migraciones, agrupados por quien los hizo.
     *
     * @return array{total:int, por_recepcionista:array, casos:Collection}
     */
    public function registrosIncompletos(Carbon $inicio, Carbon $fin): array
    {
        $casos = Estancia::with(['cliente:id,nombre,numero_documento,nacionalidad', 'habitacion:id,numero', 'recepcionista:id,nombre'])
            ->where('empresa_id', self::EMPRESA)
            ->where('tipo_llegada', '!=', 'horas')
            ->whereBetween('created_at', [$inicio, $fin])
            ->get()
            ->map(function (Estancia $e) {
                $faltas = [];
                $doc = trim((string) $e->cliente?->numero_documento);
                if ($doc === '' || preg_match('/^x+$/i', $doc)) {
                    $faltas[] = 'sin documento';
                }
                if ($this->nombreSospechoso($e->cliente?->nombre)) {
                    $faltas[] = 'nombre incompleto';
                }
                if (trim((string) $e->cliente?->nacionalidad) === '') {
                    $faltas[] = 'sin nacionalidad';
                }

                return $faltas ? [
                    'estancia_id'   => $e->id,
                    'fecha'         => $e->checkin_fecha,
                    'habitacion'    => $e->habitacion?->numero,
                    'huesped'       => $e->cliente?->nombre,
                    'recepcionista' => $e->recepcionista?->nombre ?? '—',
                    'faltas'        => $faltas,
                ] : null;
            })
            ->filter()
            ->values();

        return [
            'total' => $casos->count(),
            'por_recepcionista' => $casos->groupBy('recepcionista')->map->count()->sortDesc()->all(),
            'casos' => $casos->sortByDesc('fecha')->values(),
        ];
    }

    public function nombreSospechoso(?string $nombre): bool
    {
        return Nombre::esSospechoso($nombre);
    }

    /* ── Internas ───────────────────────────────────────────────── */

    /** Pagos que son dinero de caja del periodo (el scope excluye las copias de abonos). */
    private function pagosDelPeriodo(Carbon $inicio, Carbon $fin): Collection
    {
        return Pago::whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'estancia_id', 'monto', 'metodo_pago', 'recepcionista_id', 'created_at']);
    }

    private function abonosDelPeriodo(Carbon $inicio, Carbon $fin): Collection
    {
        return AbonoReserva::with('reserva:id,origen')
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'reserva_id', 'monto', 'metodo_pago', 'created_at']);
    }

    private function estanciasCreadas(Carbon $inicio, Carbon $fin): Collection
    {
        return Estancia::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'tipo_llegada']);
    }

    /** @return array<int,int> */
    private function estanciasPorHoras(Carbon $inicio, Carbon $fin): array
    {
        return Estancia::where('empresa_id', self::EMPRESA)
            ->where('tipo_llegada', 'horas')
            ->whereBetween('created_at', [$inicio, $fin])
            ->pluck('id')->all();
    }

    /** Noches-habitación realmente ocupadas dentro del rango (sin contar las de horas). */
    private function nochesVendidas(Carbon $inicio, Carbon $fin): int
    {
        $limIni = $inicio->copy()->startOfDay();
        $limFin = $fin->copy()->startOfDay()->addDay();

        $total = 0;
        $estancias = Estancia::where('empresa_id', self::EMPRESA)
            ->where('tipo_llegada', '!=', 'horas')
            ->whereDate('checkin_fecha', '<', $limFin)
            ->whereDate('checkout_fecha', '>=', $limIni)
            ->get(['checkin_fecha', 'checkout_fecha', 'noches']);

        foreach ($estancias as $e) {
            $ci = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
            $co = Carbon::parse($e->getRawOriginal('checkout_fecha'))->startOfDay();
            if ($co->lte($ci)) {
                $co = $ci->copy()->addDays(max(1, (int) $e->noches));
            }
            $desde = $ci->greaterThan($limIni) ? $ci : $limIni->copy();
            $hasta = $co->lessThan($limFin) ? $co : $limFin->copy();
            $noches = (int) $desde->diffInDays($hasta, false);
            if ($noches > 0) {
                $total += $noches;
            }
        }

        return $total;
    }

    private function canalDe(Estancia $e): string
    {
        if ($e->reserva?->origen) {
            return $e->reserva->origen;
        }

        return $e->tipo_llegada ?: 'sin_canal';
    }

    private function labelCanal(string $canal): string
    {
        return config('reservas.origenes')[$canal]
            ?? self::CANALES_ESTANCIA[$canal]
            ?? ($canal === 'sin_canal' ? 'Sin canal' : ucfirst(str_replace('_', ' ', $canal)));
    }
}
