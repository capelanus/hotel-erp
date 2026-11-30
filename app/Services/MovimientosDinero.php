<?php

namespace App\Services;

use App\Models\AbonoReserva;
use App\Models\Gasto;
use App\Models\Historial;
use App\Models\IngresoCaja;
use App\Models\Pago;
use App\Models\Turno;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Todo el dinero que entró y salió en un rango, en orden de hora: cada
 * cobro (estadía, adelanto de reserva, tienda, ingreso a caja) y cada salida
 * (gasto, comisión, devolución, efectivo entregado a administración), con
 * su método de pago y quién lo registró.
 *
 * Usa los mismos criterios que los cierres de turno: los pagos que solo
 * reproducen un adelanto o una noche guardada no son dinero nuevo (scope
 * 'caja' de Pago), y solo el efectivo mueve el cajón.
 */
class MovimientosDinero
{
    public const METODOS = [
        'efectivo'      => 'Efectivo',
        'yape_plin'     => 'Yape / Plin',
        'pos'           => 'POS',
        'transferencia' => 'Transferencia',
    ];

    private const TIPOS_PAGO = [
        'cobro_deuda'       => 'Cobro de saldo',
        'tiempo_adicional'  => 'Tiempo adicional',
        'horas_adicionales' => 'Horas adicionales',
        'noche_completa'    => 'Pasa a noche completa',
        'pago_taxista'      => 'Pago entregado por taxista',
    ];

    /**
     * @return Collection<int, array{at: Carbon, tipo: string, concepto: string, detalle: string,
     *                               metodo: string, monto: float, usuario_id: ?int, usuario: string}>
     */
    public function entre(Carbon $desde, Carbon $hasta, ?int $usuarioId = null): Collection
    {
        $mov = collect();
        $porUsuario = fn ($q, string $col) => $usuarioId ? $q->where($col, $usuarioId) : $q;

        /* ── Entradas ───────────────────────────────────────────── */

        $pagos = $porUsuario(Pago::with(['estancia.cliente', 'estancia.habitacion', 'recepcionista'])
            ->whereBetween('created_at', [$desde, $hasta]), 'recepcionista_id')->get();

        // Un pago a ±2 min de una renovación es el cobro de esa renovación
        // (mismo criterio que el reporte de check-ins).
        $renovaciones = Historial::where('accion', 'renovacion')
            ->whereBetween('created_at', [$desde->copy()->subMinutes(2), $hasta->copy()->addMinutes(2)])
            ->get(['entidad_id', 'created_at']);

        foreach ($pagos as $p) {
            $e = $p->estancia;
            $esRenovacion = $renovaciones->contains(fn ($h) => (int) $h->entidad_id === (int) $p->estancia_id
                && abs($h->created_at->diffInSeconds($p->created_at)) <= 120);
            $esCheckin = $e && ! $p->tipo && abs($e->created_at->diffInSeconds($p->created_at)) <= 120;

            $mov->push(['clave' => 'pago:' . $p->id] + $this->fila($p->created_at, 'entrada',
                self::TIPOS_PAGO[$p->tipo] ?? ($esRenovacion ? 'Renovación' : ($esCheckin ? 'Check-in' : 'Pago de estadía')),
                trim(($e?->habitacion ? 'Hab. ' . $e->habitacion->numero : '') . ($e?->cliente ? ' — ' . $e->cliente->nombre : ''), ' —'),
                $p->metodo_pago, (float) $p->monto, $p->recepcionista_id, $p->recepcionista?->nombre));
        }

        $abonos = $porUsuario(AbonoReserva::with(['reserva', 'usuario'])
            ->whereBetween('created_at', [$desde, $hasta]), 'usuario_id')->get();
        foreach ($abonos as $a) {
            $mov->push(['clave' => 'abono:' . $a->id] + $this->fila($a->created_at, 'entrada', 'Adelanto de reserva',
                ($a->reserva?->codigo ?? '#' . $a->reserva_id) . ($a->reserva?->nombre_huesped ? ' — ' . $a->reserva->nombre_huesped : ''),
                $a->metodo_pago, (float) $a->monto, $a->usuario_id, $a->usuario?->nombre));
        }

        $ventas = $porUsuario(Venta::with(['detalles', 'usuario', 'habitacion'])
            ->whereBetween('created_at', [$desde, $hasta]), 'usuario_id')->get();
        foreach ($ventas as $v) {
            $items = $v->detalles->map(fn ($d) => ((int) $d->cantidad > 1 ? $d->cantidad . '× ' : '') . $d->descripcion)->implode(', ');
            $mov->push(['clave' => 'venta:' . $v->id] + $this->fila($v->created_at, 'entrada', 'Tienda',
                ($v->habitacion ? 'Hab. ' . $v->habitacion->numero . ' — ' : '') . ($items ?: 'Venta #' . $v->id),
                $v->metodo_pago ?? 'efectivo', (float) $v->total, $v->usuario_id, $v->usuario?->nombre));
        }

        $ingresos = $porUsuario(IngresoCaja::with('usuario')
            ->whereBetween('created_at', [$desde, $hasta]), 'usuario_id')->get();
        foreach ($ingresos as $i) {
            $mov->push(['clave' => 'ingreso:' . $i->id] + $this->fila($i->created_at, 'entrada', 'Ingreso a caja', (string) $i->descripcion,
                'efectivo', (float) $i->monto, $i->usuario_id, $i->usuario?->nombre));
        }

        /* ── Salidas ────────────────────────────────────────────── */

        $gastos = $porUsuario(Gasto::with('usuario')
            ->whereBetween('created_at', [$desde, $hasta]), 'usuario_id')->get();
        foreach ($gastos as $g) {
            $mov->push(['clave' => 'gasto:' . $g->id] + $this->fila($g->created_at, 'salida', Gasto::$categorias[$g->categoria] ?? ucfirst((string) $g->categoria),
                (string) $g->descripcion, $g->metodo_pago ?? 'efectivo', (float) $g->monto, $g->usuario_id, $g->usuario?->nombre));
        }

        $entregas = $porUsuario(Gasto::entregas()->with('usuario')
            ->whereBetween('created_at', [$desde, $hasta]), 'usuario_id')->get();
        foreach ($entregas as $g) {
            $mov->push(['clave' => 'gasto:' . $g->id, 'entrega' => true] + $this->fila($g->created_at, 'salida', 'Entregado a administración',
                (string) $g->descripcion, 'efectivo', (float) $g->monto, $g->usuario_id, $g->usuario?->nombre));
        }

        return $mov->sortBy(fn ($m) => $m['at']->getTimestamp())->values();
    }

    /**
     * Movimientos de un turno con el efectivo que debería quedar en el
     * cajón después de cada uno, partiendo de lo que recibió del turno
     * anterior.
     *
     * @return array{movimientos: Collection, recibido: float, totales: array, efectivo_final: float}
     */
    public function delTurno(Turno $turno, float $recibido, ?Carbon $hasta = null, float $guardado = 0.0): array
    {
        $hasta ??= $turno->fin_turno ? Carbon::parse($turno->fin_turno) : now();
        $movs  = $this->entre(Carbon::parse($turno->inicio_turno), $hasta, $turno->usuario_id);

        return $this->conSaldo($movs, $recibido, $guardado);
    }

    /**
     * Con qué efectivo arranca un turno.
     *
     * Dentro del mismo día cada turno recibe lo que contó el anterior y lo
     * suma a su cuenta. El PRIMER turno del día (el de las 07:00) es distinto:
     * recibe todo el efectivo de los turnos del día anterior, pero lo guarda
     * para entregarlo a administración y su cuenta empieza siempre de cero.
     * Esa plata es «guardado»: las entregas a administración salen primero
     * de ahí y no restan de lo que el recepcionista cobró.
     *
     * @return array{recibido: float, guardado: float, anterior: ?Turno}
     */
    public function arranque(Carbon $inicio, ?int $excluirId = null): array
    {
        $anterior = self::turnoAnterior($inicio, $excluirId);
        $monto    = (float) ($anterior?->efectivo_anterior ?? 0);
        if (! $anterior || $monto <= 0) {
            return ['recibido' => 0.0, 'guardado' => 0.0, 'anterior' => $anterior];
        }

        // Día hotelero de este turno (quien entra a las 06:59 es el de la mañana).
        $margen = \App\Console\Commands\CortarTurnosDia::MARGEN_MINUTOS;
        $ref    = $inicio->copy()->addMinutes($margen);
        $corte  = ($ref->hour >= 7 ? $ref->copy() : $ref->copy()->subDay())->setTime(7, 0, 0);
        $primeroDelDia = \App\Console\Commands\CortarTurnosDia::vieneDelDiaAnterior($anterior, $corte);

        return $primeroDelDia
            ? ['recibido' => 0.0, 'guardado' => round($monto, 2), 'anterior' => $anterior]
            : ['recibido' => round($monto, 2), 'guardado' => 0.0, 'anterior' => $anterior];
    }

    /**
     * El cajón ahora mismo: el turno de recepción abierto, lo que recibió
     * del turno anterior (su conteo al cerrar) y todo el efectivo que entró
     * y salió desde que empezó. Cuenta lo que registró cualquiera, no solo
     * el recepcionista: si administración cobra un abono o se lleva el
     * efectivo durante el turno, la plata sale del mismo cajón.
     *
     * @return array{turno: Turno, movimientos: Collection, recibido: float, totales: array, efectivo_final: float}|null
     */
    public function cajaEnCurso(): ?array
    {
        $turno = Turno::with('usuario')
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->latest('inicio_turno')
            ->first();
        if (! $turno) {
            return null;
        }

        $inicio = Carbon::parse($turno->inicio_turno);
        $arr    = $this->arranque($inicio, $turno->id);

        return ['turno' => $turno] + $this->conSaldo($this->entre($inicio, now()), $arr['recibido'], $arr['guardado']);
    }

    /**
     * Entregas de efectivo a administración que pertenecen al día hotelero
     * que empieza en $desdeDia (07:00). Cada entrega cuenta en el día del
     * TURNO en que se hizo, no en el de su hora: si el turno noche entrega
     * a las 07:11 lo cobrado durante la noche, eso es del día anterior.
     */
    public function entregasDelDia(Carbon $desdeDia, ?int $empresaId = null): Collection
    {
        $diaBuscado = $desdeDia->toDateString();
        $candidatas = Gasto::entregas()->with(['usuario', 'recibidoPor'])
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->whereBetween('created_at', [$desdeDia->copy()->subDay(), $desdeDia->copy()->addDays(2)])
            ->orderBy('created_at')
            ->get();

        return $candidatas->filter(function ($g) use ($diaBuscado) {
            $turno = Turno::where('usuario_id', $g->usuario_id)
                ->where('inicio_turno', '<=', $g->created_at)
                ->where(fn ($q) => $q->whereNull('fin_turno')->orWhere('fin_turno', '>=', $g->created_at->copy()->subMinutes(5)))
                ->latest('inicio_turno')
                ->first();
            $referencia = $turno ? Carbon::parse($turno->inicio_turno) : $g->created_at->copy();

            return ($referencia->hour < 7 ? $referencia->copy()->subDay() : $referencia)->toDateString() === $diaBuscado;
        })->values();
    }

    /** Último turno de recepción cerrado antes de $inicio (mismo criterio que el cuadre de caja). */
    public static function turnoAnterior(Carbon $inicio, ?int $excluirId = null): ?Turno
    {
        return Turno::where('estado', 'cerrado')
            ->whereNotNull('fin_turno')
            ->when($excluirId, fn ($q) => $q->where('id', '!=', $excluirId))
            ->where('fin_turno', '<=', $inicio->copy()->addMinutes(2))
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->orderByDesc('fin_turno')
            ->first();
    }

    /**
     * Agrega el saldo de efectivo corrido y los totales por método.
     *
     * $guardado es el efectivo de turnos anteriores que el primer turno del
     * día tiene apartado para administración: no entra en el saldo, y cada
     * entrega a administración se descuenta primero de ahí (la fila lleva
     * 'de_guardado' con la parte que salió de lo apartado).
     */
    public function conSaldo(Collection $movs, float $recibido = 0.0, float $guardado = 0.0): array
    {
        $saldo = $recibido;
        $guardadoRestante = $guardado;
        $movs = $movs->map(function ($m) use (&$saldo, &$guardadoRestante) {
            $m['de_guardado'] = 0.0;
            if ($m['metodo'] === 'efectivo') {
                $monto = $m['monto'];
                if (! empty($m['entrega']) && $guardadoRestante > 0) {
                    $m['de_guardado'] = round(min($monto, $guardadoRestante), 2);
                    $guardadoRestante = round($guardadoRestante - $m['de_guardado'], 2);
                    $monto -= $m['de_guardado'];
                }
                $saldo += $m['tipo'] === 'entrada' ? $monto : -$monto;
            }
            $m['efectivo_en_caja'] = round($saldo, 2);

            return $m;
        });

        return [
            'movimientos'        => $movs,
            'recibido'           => round($recibido, 2),
            'guardado'           => round($guardado, 2),
            'guardado_entregado' => round($guardado - $guardadoRestante, 2),
            'guardado_pendiente' => round($guardadoRestante, 2),
            'totales'            => $this->totales($movs),
            'efectivo_final'     => round($saldo, 2),
        ];
    }

    /** @return array<string, array{entrada: float, salida: float}> por método, más 'total'. */
    public function totales(Collection $movs): array
    {
        $t = [];
        foreach (array_keys(self::METODOS) as $metodo) {
            $t[$metodo] = [
                'entrada' => round((float) $movs->where('tipo', 'entrada')->where('metodo', $metodo)->sum('monto'), 2),
                'salida'  => round((float) $movs->where('tipo', 'salida')->where('metodo', $metodo)->sum('monto'), 2),
            ];
        }
        $t['total'] = [
            'entrada' => round((float) $movs->where('tipo', 'entrada')->sum('monto'), 2),
            'salida'  => round((float) $movs->where('tipo', 'salida')->sum('monto'), 2),
        ];

        return $t;
    }

    /**
     * Lo que ingresó por cada medio, a partir de los totales de un bloque:
     * efectivo, Yape/Plin (con transferencias: es dinero que no está en el
     * cajón y se cuadra contra el celular o el banco) y POS.
     *
     * @return array{efectivo: float, yape_plin: float, pos: float, total: float}
     */
    public function ingresosPorMetodo(array $totales): array
    {
        $r = [
            'efectivo'  => round((float) ($totales['efectivo']['entrada'] ?? 0), 2),
            'yape_plin' => round((float) ($totales['yape_plin']['entrada'] ?? 0) + (float) ($totales['transferencia']['entrada'] ?? 0), 2),
            'pos'       => round((float) ($totales['pos']['entrada'] ?? 0), 2),
        ];

        return $r + ['total' => round(array_sum($r), 2)];
    }

    /** ¿Es el turno de la noche, el último del día hotelero? Su resumen lleva el total de las 24 horas. */
    public static function esTurnoNoche(Turno $turno): bool
    {
        return $turno->turno_tipo
            ? $turno->turno_tipo === 'noche'
            : Carbon::parse($turno->inicio_turno)->hour >= 19;
    }

    /** 07:00 del día hotelero al que pertenece un turno (quien entra a las 06:59 es el de la mañana). */
    public static function diaHoteleroDe(Turno $turno): Carbon
    {
        $ref = Carbon::parse($turno->inicio_turno)->addMinutes(\App\Console\Commands\CortarTurnosDia::MARGEN_MINUTOS);

        return ($ref->hour >= 7 ? $ref->copy() : $ref->copy()->subDay())->setTime(7, 0, 0);
    }

    /**
     * Resumen financiero del día hotelero (07:00 → 07:00): cuánto ingresó en
     * efectivo, Yape/Plin y POS en cada turno de recepción —cada uno empieza
     * de 0— y el total de las 24 horas. Lo que cobró alguien fuera de un
     * turno de recepción (administración) va en una fila aparte para que el
     * total sea todo el dinero del día.
     *
     * @return array{desde: Carbon, hasta: Carbon, turnos: Collection, fuera: ?array, total: array}
     */
    public function resumenDia(Carbon $diaInicio): array
    {
        $diaFin = $diaInicio->copy()->addDay();
        $margen = \App\Console\Commands\CortarTurnosDia::MARGEN_MINUTOS;

        // Todos los turnos de recepción que tocan el día: lo que registraron
        // ya está en la cuenta de algún turno (de este día o del vecino).
        $tocan = Turno::with('usuario')
            ->where('inicio_turno', '<', $diaFin)
            ->where(fn ($q) => $q->whereNull('fin_turno')->orWhere('fin_turno', '>', $diaInicio))
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->orderBy('inicio_turno')
            ->get();

        $asignados = collect();
        $filas = collect();
        foreach ($tocan as $t) {
            $desde = Carbon::parse($t->inicio_turno);
            $hasta = $t->fin_turno ? Carbon::parse($t->fin_turno) : now();
            $movs  = $this->entre($desde, $hasta, $t->usuario_id);
            $asignados = $asignados->merge($movs->pluck('clave'));

            $delDia = $desde->gte($diaInicio->copy()->subMinutes($margen)) && $desde->lt($diaFin->copy()->subMinutes($margen));
            if (! $delDia) {
                continue;
            }
            $filas->push([
                'turno'   => $t,
                'nombre'  => $t->usuario?->nombre ?? '—',
                'tipo'    => $t->turno_tipo,
                'desde'   => $desde,
                'hasta'   => $hasta,
                'abierto' => $t->estado !== 'cerrado',
            ] + $this->ingresosPorMetodo($this->totales($movs)));
        }

        $sueltos = $this->entre($diaInicio, $diaFin)->reject(fn ($m) => $asignados->contains($m['clave']))->values();
        $fuera   = $this->ingresosPorMetodo($this->totales($sueltos));

        $total = [];
        foreach (['efectivo', 'yape_plin', 'pos', 'total'] as $k) {
            $total[$k] = round((float) $filas->sum($k) + $fuera[$k], 2);
        }

        return [
            'desde'  => $diaInicio,
            'hasta'  => $diaFin,
            'turnos' => $filas,
            'fuera'  => $fuera['total'] > 0 ? $fuera : null,
            'total'  => $total,
        ];
    }

    public static function metodoLabel(?string $metodo): string
    {
        return self::METODOS[$metodo ?? ''] ?? ucfirst(str_replace('_', ' ', (string) $metodo));
    }

    private function fila(Carbon $at, string $tipo, string $concepto, string $detalle, ?string $metodo, float $monto, ?int $usuarioId, ?string $usuario): array
    {
        return [
            'at'         => $at,
            'tipo'       => $tipo,
            'concepto'   => $concepto,
            'detalle'    => $detalle,
            'metodo'     => $metodo ?: 'efectivo',
            'monto'      => round($monto, 2),
            'usuario_id' => $usuarioId,
            'usuario'    => $usuario ?? '—',
        ];
    }
}
