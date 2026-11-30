<?php

namespace App\Services;

use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Calendario de disponibilidad por tipo de habitación, noche a noche, al
 * estilo del extranet de Booking.
 *
 * Lo que dice «a la venta» sale de TarifarioService::inventario() para esa
 * noche: la misma llamada con la que la web (/reservar) decide si puede
 * vender una noche. Así el calendario no puede decir que hay sitio cuando la
 * web no lo vende, ni al revés. Las reservas de la web, las que carga
 * recepción y las que entran por iCal de Booking son todas filas de
 * `reservas`, así que aparecen solas en cuanto se crean.
 *
 * Encima de eso agrega el detalle de quién ocupa cada noche, que la web no
 * necesita pero recepción sí.
 */
class CalendarioDisponibilidad
{
    private const EMPRESA = 1;

    /** Tope para no recalcular medio año de golpe en una sola página. */
    public const DIAS_MAX = 62;

    public function __construct(private TarifarioService $tarifario, private TarifaDiaria $tarifaDiaria)
    {
    }

    /**
     * @return array{
     *   desde: Carbon, fechas: list<string>, hoy: string,
     *   tipos: list<array<string, mixed>>,
     *   reservas: array<int, array<string, mixed>>,
     *   estancias: array<int, array<string, mixed>>
     * }
     */
    public function rango(Carbon $desde, int $dias): array
    {
        $desde = $desde->copy()->startOfDay();
        $dias  = max(1, min(self::DIAS_MAX, $dias));
        $hasta = $desde->copy()->addDays($dias); // exclusiva

        $habitaciones = Habitacion::where('empresa_id', self::EMPRESA)->get(['id', 'numero', 'tipo', 'estado', 'ventana_calle']);
        $tipoDeHab    = $habitaciones->pluck('tipo', 'id');
        $esVentana    = $habitaciones->where('ventana_calle', true)->pluck('id')->flip();

        // Mismo filtro que TarifarioService::reservasSolapadas, para toda la
        // ventana de una vez y con los datos que hacen falta para mostrarlas.
        $reservas = Reserva::where('empresa_id', self::EMPRESA)
            ->bloqueanCupo()
            ->where('fecha_llegada', '<', $hasta->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL noches DAY) > ?', [$desde->toDateString()])
            ->with(['habitacion:id,numero,tipo', 'abonos'])
            ->orderBy('fecha_llegada')
            ->get();

        // Estancias activas, por habitación, para poner nombre a las que
        // bloquean cada noche.
        $estanciaPorHab = Estancia::where('empresa_id', self::EMPRESA)
            ->where('estado', 'ocupada')
            ->with(['cliente:id,nombre', 'habitacion:id,numero,tipo'])
            ->orderBy('id')
            ->get()
            ->keyBy('habitacion_id');

        $ocultos   = $this->tarifario->tiposOcultosManualmente();
        // Precios de temporada de la ventana: una sola consulta.
        $temporada = $this->tarifaDiaria->precios($desde, $hasta->copy()->subDay());
        $hoy     = Carbon::today()->toDateString();

        $tipos = [];
        foreach ($this->tarifario->tiposMeta as $clave => $meta) {
            // La ventana a la calle (307) se lleva aparte: no cuenta en su tipo.
            $conVentana = $habitaciones->where('tipo', $clave)->where('ventana_calle', true);
            $delTipo    = $habitaciones->where('tipo', $clave)->reject(fn ($h) => (bool) $h->ventana_calle);
            $tipos[$clave] = [
                'tipo'          => $clave,
                'label'         => $meta['label'],
                'pax'           => $meta['pax'],
                'habitaciones'  => $delTipo->count(),
                'fuera'         => $delTipo->where('estado', 'no_disponible')->count(),
                'oculta_web'    => in_array($clave, $ocultos, true),
                // Habitaciones con ventana a la calle de este tipo: se llevan
                // aparte (no suman en la fila del tipo) y tienen su propia fila.
                'ventana_num'   => $conVentana->pluck('numero')->values()->all(),
                'ventana'       => [],
                'dias'          => [],
            ];
        }

        $fechas = [];
        for ($d = $desde->copy(); $d->lt($hasta); $d->addDay()) {
            $fecha    = $d->toDateString();
            $fechas[] = $fecha;
            $noche    = [$d->copy(), $d->copy()->addDay()];

            $inv          = $this->tarifario->inventario(...$noche);
            $habsConHuesp = $this->tarifario->bloqueadasPorEstancia(...$noche);
            $deEstaNoche  = $this->reservasDeLaNoche($reservas, $d);

            foreach ($tipos as $clave => &$t) {
                // Lo que ocupa la ventana a la calle no resta en la fila del tipo.
                $resIds = $deEstaNoche
                    ->reject(fn (Reserva $r) => $r->habitacion_id && $esVentana->has($r->habitacion_id))
                    ->filter(fn (Reserva $r) => ($r->habitacion_id ? $tipoDeHab->get($r->habitacion_id) : $r->tipo_habitacion) === $clave)
                    ->pluck('id')->values()->all();

                $estIds = collect($habsConHuesp)
                    ->filter(fn ($habId) => ! $esVentana->has($habId) && $tipoDeHab->get($habId) === $clave && $estanciaPorHab->has($habId))
                    ->map(fn ($habId) => $estanciaPorHab->get($habId)->id)
                    ->values()->all();

                $capacidad = (int) ($inv[$clave]['capacidad'] ?? 0);
                $libres    = (int) ($inv[$clave]['libres'] ?? 0);
                $ocupadas  = count($resIds) + count($estIds);

                // Con ventana a la calle, libres esa noche. Se calcula con lo
                // que el bucle ya tiene en memoria (las habitaciones, quien
                // ocupa cada una y las reservas de la noche) en vez de volver
                // a preguntarle al tarifario dia por dia.
                if ($t['ventana_num'] !== []) {
                    $fijadas = $deEstaNoche->pluck('habitacion_id')->filter()->flip();
                    $libresVentana = $habitaciones
                        ->where('tipo', $clave)
                        ->where('ventana_calle', true)
                        ->reject(fn ($h) => in_array($h->id, $habsConHuesp, true)
                            || $fijadas->has($h->id)
                            // Mismo criterio que TarifarioService::inventario(): hoy solo
                            // tapa una habitación ocupada; la limpieza termina antes del check-in.
                            || ($fecha <= $hoy && $h->estado === 'ocupada'));

                    $t['ventana'][$fecha] = [
                        'libres'  => $libresVentana->count(),
                        'numeros' => $libresVentana->pluck('numero')->values()->all(),
                    ];
                }

                $t['dias'][$fecha] = [
                    'capacidad'    => $capacidad,
                    'libres'       => $libres,
                    'reservas'     => $resIds,
                    'alojados'     => $estIds,
                    // Hoy no se venden las habitaciones por limpiar u
                    // ocupadas sin registro de salida: no son reservas, pero
                    // tampoco están a la venta.
                    'no_listas'    => max(0, $capacidad - $libres - $ocupadas),
                    'estado'       => $this->estado($capacidad, $libres, $ocupadas),
                    // Con precio de temporada esa noche vale eso, también como
                    // primera noche (ver TarifaDiaria): no se muestra recargo.
                    'precio'       => isset($temporada[$clave][$fecha])
                        ? $temporada[$clave][$fecha]
                        : (isset($inv[$clave]['precio_min']) ? (float) $inv[$clave]['precio_min'] : null),
                    'precio_1ra'   => isset($temporada[$clave][$fecha]) ? null : ($inv[$clave]['precio_primera_min'] ?? null),
                    'temporada'    => isset($temporada[$clave][$fecha]),
                ];
            }
            unset($t);
        }

        foreach ($tipos as &$t) {
            $t['tramos'] = $this->tramos($t['dias']);
        }
        unset($t);

        return [
            'desde'     => $desde,
            'fechas'    => $fechas,
            'hoy'       => $hoy,
            'tipos'     => array_values($tipos),
            'reservas'  => $reservas->mapWithKeys(fn (Reserva $r) => [$r->id => $this->datosReserva($r, $tipoDeHab)])->all(),
            'estancias' => $estanciaPorHab->mapWithKeys(fn (Estancia $e) => [$e->id => $this->datosEstancia($e)])->all(),
        ];
    }

    /** Reservas que ocupan la noche $d: llegan ese día o antes y salen después. */
    private function reservasDeLaNoche(Collection $reservas, Carbon $d): Collection
    {
        return $reservas->filter(function (Reserva $r) use ($d) {
            $llegada = $r->fecha_llegada->copy()->startOfDay();

            return $llegada->lte($d) && $llegada->copy()->addDays((int) $r->noches)->gt($d);
        });
    }

    /**
     * Noches seguidas con el mismo estado, juntas: la fila «Estado» las pinta
     * como una sola barra en vez de repetir «Disponible» en cada día.
     *
     * @param  array<string, array{estado: string}>  $dias  en orden de fecha
     * @return list<array{estado: string, desde: string, hasta: string, dias: int}>
     */
    private function tramos(array $dias): array
    {
        $tramos = [];

        foreach ($dias as $fecha => $dia) {
            $ultimo = array_key_last($tramos);

            if ($ultimo !== null && $tramos[$ultimo]['estado'] === $dia['estado']) {
                $tramos[$ultimo]['hasta'] = $fecha;
                $tramos[$ultimo]['dias']++;
                continue;
            }

            $tramos[] = ['estado' => $dia['estado'], 'desde' => $fecha, 'hasta' => $fecha, 'dias' => 1];
        }

        return $tramos;
    }

    private function estado(int $capacidad, int $libres, int $ocupadas): string
    {
        if ($capacidad === 0) {
            return 'sin_habitaciones';
        }
        if ($ocupadas > $capacidad) {
            return 'sobreventa';
        }

        return $libres > 0 ? 'disponible' : 'agotada';
    }

    /** @return array<string, mixed> */
    private function datosReserva(Reserva $r, Collection $tipoDeHab): array
    {
        $salida = $r->fecha_llegada->copy()->addDays(max(1, (int) $r->noches));

        return [
            'id'         => $r->id,
            'codigo'     => $r->codigo,
            'nombre'     => $r->nombre_huesped,
            'origen'     => $r->origen,
            'origen_lbl' => $r->origenLabel(),
            'estado_lbl' => $r->estadoEnum()->label(),
            'llegada'    => $r->fecha_llegada->format('d/m'),
            'hora'       => substr((string) $r->hora_llegada, 0, 5),
            'salida'     => $salida->format('d/m'),
            'noches'     => (int) $r->noches,
            'pax'        => (int) $r->num_pax,
            'habitacion' => $r->habitacion?->numero,
            'abonado'    => round((float) $r->total_abonado, 2),
            'total'      => round((float) $r->total + (float) ($r->early_checkin_cobro ?? 0), 2),
            'url'        => route('reservas.show', $r),
        ];
    }

    /** @return array<string, mixed> */
    private function datosEstancia(Estancia $e): array
    {
        $salida = Carbon::parse(substr((string) $e->getRawOriginal('checkout_fecha'), 0, 10)
            . ' ' . ($e->getRawOriginal('checkout_hora') ?: '12:00'));

        return [
            'id'         => $e->id,
            'nombre'     => $e->cliente?->nombre ?? 'Huésped',
            'habitacion' => $e->habitacion?->numero,
            'salida'     => $salida->format('d/m H:i'),
            'tipo'       => $e->tipo_llegada,
            'url'        => route('estancias.detalle', $e->id),
        ];
    }
}
