<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Models\Estancia;
use App\Models\Habitacion;
use App\Models\Reserva;
use App\Models\WebTipoOverride;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Unica fuente de verdad para precio y disponibilidad por tipo de
 * habitacion. Extraido de BookingController para que /reservar y el
 * endpoint publico /api/web/tarifario usen exactamente el mismo calculo
 * y nunca vuelvan a divergir (ver docs/superpowers/specs/2026-09-07-erp-web-tarifario-sync-design.md).
 */
class TarifarioService
{
    private const EMPRESA = 1;

    /**
     * Estados de habitacion que la sacan del inventario vendible por completo,
     * en cualquier fecha, hasta que recepcion los cambie en el ERP. Es el
     * estado para una habitación fuera de servicio (reparación, obra).
     */
    private const ESTADOS_FUERA = ['no_disponible'];

    /**
     * Estados transitorios: la habitacion sigue siendo vendible a futuro,
     * pero no para un rango que incluya hoy.
     *
     * Solo 'ocupada'. La limpieza ('mantenimiento' tras un check-out o un
     * cambio de habitación, y 'limpieza') NO bloquea hoy: dura unas horas
     * y termina antes del check-in de las 13:00. Cuando bloqueaba, una
     * mañana con todas las estándar recién desocupadas dejaba el tipo
     * «agotado» y recepción no podía reservar para esa misma tarde
     * (18/10, 302-304-306-403-406 limpiándose a las 10:00).
     *
     * Antes aún, 'mantenimiento' estaba en ESTADOS_FUERA y sacaba la
     * habitación de TODAS las fechas: la web no la ofrecía ni para el mes
     * siguiente y el iCal cerraba el tipo en Booking todo el año.
     */
    private const ESTADOS_TRANSITORIOS = ['ocupada'];

    /**
     * Los tipos y sus etiquetas son los mismos del ERP
     * (ver resources/views/kiosco/tarifario.blade.php).
     */
    public array $tiposMeta = [
        'estandar' => [
            'label' => 'Estándar',
            'desc'  => 'Cama matrimonial con baño privado y agua caliente. Acogedora y funcional.',
            'pax'   => 2,
        ],
        'doble_2_1' => [
            'label' => 'Doble 2+1',
            'desc'  => 'Una cama matrimonial y una simple. Ideal para tres, o para dos con espacio de sobra.',
            'pax'   => 3,
        ],
        'doble_2_2' => [
            'label' => 'Doble 2+2',
            'desc'  => 'Dos camas matrimoniales en la misma habitación. Para familias o grupos de cuatro.',
            'pax'   => 4,
        ],
    ];

    /** Habitaciones que el hotel puede vender (excluye mantenimiento y no_disponible). */
    public function habitacionesVendibles(): Collection
    {
        return Habitacion::where('empresa_id', self::EMPRESA)
            ->whereNotIn('estado', self::ESTADOS_FUERA)
            ->get(['id', 'numero', 'tipo', 'estado', 'ventana_calle', 'precio_noche', 'precio_primera_noche']);
    }

    /**
     * IDs de habitacion ocupadas por una estancia que se solapa con el rango.
     * Una estancia activa bloquea, como minimo, hasta manana: si el huesped
     * extendio su salida el campo noches puede haber quedado corto.
     */
    public function bloqueadasPorEstancia(Carbon $llegada, Carbon $salida): array
    {
        return Estancia::where('empresa_id', self::EMPRESA)
            ->where('estado', 'ocupada')
            ->get(['habitacion_id', 'checkin_fecha', 'checkout_fecha', 'noches', 'tipo_llegada'])
            ->filter(function ($e) use ($llegada, $salida) {
                if (! $e->habitacion_id) {
                    return false;
                }
                $ini = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();

                return $ini->lt($salida) && $this->finDeEstancia($e)->gt($llegada);
            })
            ->pluck('habitacion_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Hasta cuándo ocupa una estancia (exclusivo). Manda checkout_fecha, que es
     * lo que mueven las renovaciones; noches queda como respaldo por si el dato
     * viniera incompleto. Una estancia activa bloquea como mínimo hasta mañana:
     * si el huésped extendió y nadie lo registró, preferimos no vender la noche.
     */
    private function finDeEstancia(Estancia $e): Carbon
    {
        $ini = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
        $fin = Carbon::parse($e->getRawOriginal('checkout_fecha'))->startOfDay();

        if ($fin->lte($ini)) {
            $fin = $ini->copy()->addDays(max(1, (int) $e->noches));
        }

        $manana = Carbon::tomorrow();

        return $fin->lt($manana) ? $manana->copy() : $fin;
    }

    /**
     * Reservas que bloquean cupo y se solapan con el rango (ver
     * Reserva::scopeBloqueanCupo: una solicitada deja de bloquear cuando
     * vence su plazo de adelanto). $excluirReservaId permite recalcular la
     * disponibilidad al reprogramar sin que la reserva se bloquee a si misma.
     *
     * Las reservas que entran por iCal de Booking.com tambien estan aqui:
     * desde la fase 3 cada evento del feed es una reserva, asi que no hace
     * falta contar ical_bloqueos aparte (eso duplicaria el bloqueo).
     */
    public function reservasSolapadas(Carbon $llegada, Carbon $salida, ?int $excluirReservaId = null): Collection
    {
        return Reserva::where('empresa_id', self::EMPRESA)
            ->bloqueanCupo()
            ->when($excluirReservaId, fn ($q) => $q->where('id', '!=', $excluirReservaId))
            ->where('fecha_llegada', '<', $salida->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL noches DAY) > ?', [$llegada->toDateString()])
            ->get(['id', 'habitacion_id', 'tipo_habitacion', 'fecha_llegada', 'noches']);
    }

    /**
     * Tramos en los que un tipo se queda sin una sola unidad libre, para
     * exportarlos por iCal a Booking.com y que deje de vender lo que ya
     * vendimos por la web o por recepcion.
     *
     * @return list<array{inicio: Carbon, fin: Carbon}> fin exclusiva
     */
    public function tramosSinCupo(string $tipo, Carbon $desde, Carbon $hasta): array
    {
        $desde = $desde->copy()->startOfDay();
        $hasta = $hasta->copy()->startOfDay();

        $habitaciones = $this->habitacionesVendibles()->where('tipo', $tipo);
        $capacidad    = $habitaciones->count();

        if ($capacidad === 0) {
            // Sin unidades vendibles no hay nada que ofrecer: se cierra todo.
            return [['inicio' => $desde->copy(), 'fin' => $hasta->copy()->addDay()]];
        }

        $idsDelTipo = $habitaciones->pluck('id')->flip();

        // Habitaciones de este tipo ocupadas por una estancia, dia a dia.
        $porDiaHabitacion = [];
        $porDiaTipo       = [];

        foreach (Estancia::where('empresa_id', self::EMPRESA)->where('estado', 'ocupada')
            ->get(['habitacion_id', 'checkin_fecha', 'checkout_fecha', 'noches', 'tipo_llegada']) as $e) {
            if (! $e->habitacion_id || ! $idsDelTipo->has($e->habitacion_id)) {
                continue;
            }
            $ini = Carbon::parse($e->getRawOriginal('checkin_fecha'))->startOfDay();
            $this->marcarDias($porDiaHabitacion, $ini, $this->finDeEstancia($e), $desde, $hasta, $e->habitacion_id);
        }

        foreach (Reserva::where('empresa_id', self::EMPRESA)->bloqueanCupo()
            ->where('fecha_llegada', '<=', $hasta->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL GREATEST(noches,1) DAY) > ?', [$desde->toDateString()])
            ->get(['habitacion_id', 'tipo_habitacion', 'fecha_llegada', 'noches']) as $r) {
            $esDelTipo = $r->habitacion_id ? $idsDelTipo->has($r->habitacion_id) : $r->tipo_habitacion === $tipo;
            if (! $esDelTipo) {
                continue;
            }
            $ini = $r->fecha_llegada->copy()->startOfDay();
            $fin = $ini->copy()->addDays(max(1, (int) $r->noches));

            if ($r->habitacion_id) {
                $this->marcarDias($porDiaHabitacion, $ini, $fin, $desde, $hasta, $r->habitacion_id);
            } else {
                $this->contarDias($porDiaTipo, $ini, $fin, $desde, $hasta);
            }
        }

        // Dias cerrados -> tramos contiguos.
        $tramos  = [];
        $inicio  = null;
        $anterior = null;

        for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
            $clave    = $d->toDateString();
            $ocupadas = count($porDiaHabitacion[$clave] ?? []) + ($porDiaTipo[$clave] ?? 0);
            $cerrado  = ($capacidad - $ocupadas) <= 0;

            if ($cerrado && $inicio === null) {
                $inicio = $d->copy();
            } elseif (! $cerrado && $inicio !== null) {
                $tramos[] = ['inicio' => $inicio, 'fin' => $d->copy()];
                $inicio = null;
            }
            $anterior = $d->copy();
        }

        if ($inicio !== null && $anterior !== null) {
            $tramos[] = ['inicio' => $inicio, 'fin' => $anterior->copy()->addDay()];
        }

        return $tramos;
    }

    /** @param  array<string, array<int,bool>>  $mapa */
    private function marcarDias(array &$mapa, Carbon $ini, Carbon $fin, Carbon $desde, Carbon $hasta, int $habitacionId): void
    {
        for ($d = $ini->copy(); $d->lt($fin); $d->addDay()) {
            if ($d->lt($desde) || $d->gt($hasta)) {
                continue;
            }
            $mapa[$d->toDateString()][$habitacionId] = true;
        }
    }

    /** @param  array<string, int>  $mapa */
    private function contarDias(array &$mapa, Carbon $ini, Carbon $fin, Carbon $desde, Carbon $hasta): void
    {
        for ($d = $ini->copy(); $d->lt($fin); $d->addDay()) {
            if ($d->lt($desde) || $d->gt($hasta)) {
                continue;
            }
            $mapa[$d->toDateString()] = ($mapa[$d->toDateString()] ?? 0) + 1;
        }
    }

    /**
     * Calculo puro de inventario a partir de datos ya obtenidos del ERP.
     * Sin acceso a base de datos: separado de inventario() para poder
     * probarlo con datos en memoria (el suite de este repo no puede correr
     * migraciones contra SQLite — ver Global Constraints del plan).
     *
     * @param  Collection<int, Habitacion>  $habitaciones  con id, tipo, estado, precio_noche
     * @param  array<int, int>  $porEstancia  ids de habitacion bloqueados por una estancia activa
     * @param  Collection<int, Reserva>  $reservas  con habitacion_id, tipo_habitacion
     * @return array<string, array{capacidad:int, libres:int, precio_min:float|null}>
     */
    public function inventarioDesdeColecciones(
        Collection $habitaciones,
        array $porEstancia,
        Collection $reservas,
        bool $incluyeHoy,
    ): array {
        $porReservaId = $reservas->pluck('habitacion_id')->filter()->unique()->all();

        $porReservaTipo = $reservas
            ->filter(fn ($r) => ! $r->habitacion_id && $r->tipo_habitacion)
            ->groupBy('tipo_habitacion')
            ->map->count();

        $bloqueadas = array_flip(array_merge($porEstancia, $porReservaId));

        $inv = [];
        foreach ($habitaciones as $h) {
            /* Las habitaciones con ventana a la calle (hoy la 307) se llevan
               aparte: no forman parte del cupo de su tipo y se venden solo
               como "ventana a la calle" (ver ventanaCalle()). Decisión del
               dueño del 31/10/2026: las estándar son 10, no 11. */
            if ($h->ventana_calle ?? false) {
                continue;
            }
            $tipo = $h->tipo;
            $inv[$tipo] ??= ['capacidad' => 0, 'libres' => 0, 'precio_min' => null, 'precio_primera_min' => null];

            $inv[$tipo]['capacidad']++;
            $inv[$tipo]['precio_min'] = $inv[$tipo]['precio_min'] === null
                ? (float) $h->precio_noche
                : min($inv[$tipo]['precio_min'], (float) $h->precio_noche);

            // Solo cuenta si la habitacion tiene recargo de primera noche.
            // Si ninguna del tipo lo tiene, queda null y no hay escalon.
            if ($h->precio_primera_noche !== null) {
                $inv[$tipo]['precio_primera_min'] = $inv[$tipo]['precio_primera_min'] === null
                    ? (float) $h->precio_primera_noche
                    : min($inv[$tipo]['precio_primera_min'], (float) $h->precio_primera_noche);
            }

            if ($incluyeHoy && in_array($h->estado, self::ESTADOS_TRANSITORIOS, true)) {
                continue;
            }
            if (isset($bloqueadas[$h->id])) {
                continue;
            }

            $inv[$tipo]['libres']++;
        }

        foreach ($inv as $tipo => &$datos) {
            $reservado = (int) ($porReservaTipo[$tipo] ?? 0);
            $datos['libres'] = max(0, $datos['libres'] - $reservado);
        }

        return $inv;
    }

    /**
     * Calcula, tipo por tipo, cuantas habitaciones quedan realmente libres
     * en el rango pedido, respetando la disposicion del ERP.
     *
     * Ademas de precio_primera_min (el recargo real, sin tocar), agrega
     * precio_primera_promo_min: el precio de la primera noche con la promo
     * activa aplicada (ver descuentoPrimeraNoche()), o null si no hay
     * promo activa o el tipo no tiene recargo de primera noche que
     * descontar. precio_primera_min NUNCA se sobreescribe: lo sigue leyendo
     * quien necesite el precio real sin promo.
     *
     * @return array<string, array{capacidad:int, libres:int, precio_min:float|null, precio_primera_min:float|null, precio_primera_promo_min:float|null}>
     */
    /**
     * CANAL INTERNO (recepcion, kiosco, ERP) y importacion de OTA.
     * Devuelve el recargo de primera noche TAL CUAL esta en la columna
     * habitaciones.precio_primera_noche. No usar en caminos publicos:
     * para la web directa existe inventarioPublico().
     */
    public function inventario(Carbon $llegada, Carbon $salida, ?int $excluirReservaId = null): array
    {
        $habitaciones = $this->habitacionesVendibles();
        $incluyeHoy   = $llegada->lte(Carbon::today());
        $porEstancia  = $this->bloqueadasPorEstancia($llegada, $salida);
        $reservas     = $this->reservasSolapadas($llegada, $salida, $excluirReservaId);

        $inv = $this->inventarioDesdeColecciones($habitaciones, $porEstancia, $reservas, $incluyeHoy);

        $descuento = $this->descuentoPrimeraNoche();
        foreach ($inv as &$datos) {
            $datos['precio_primera_promo_min'] = ($datos['precio_primera_min'] !== null && $descuento > 0)
                ? max($datos['precio_min'], $datos['precio_primera_min'] - $descuento)
                : null;
        }
        unset($datos);

        return $inv;
    }

    /**
     * CANAL PUBLICO: web directa (mihostal.example.com) y motor /reservar.
     *
     * Igual que inventario() pero SIN recargo de primera noche: en el canal
     * web la Estandar cuesta su precio_noche desde la primera noche
     * (decision de negocio del 2026-10-06). No es una promocion, es la
     * tarifa del canal: por eso NO depende de config/promociones.php y
     * nadie puede devolverla a 100 apagando un flag.
     *
     * La columna habitaciones.precio_primera_noche NO se modifica: la
     * siguen leyendo recepcion (ReservaController, EstanciaController),
     * el kiosco y la importacion de OTA (IcalReservas), donde el recargo
     * sigue vigente.
     */
    public function inventarioPublico(Carbon $llegada, Carbon $salida, ?int $excluirReservaId = null): array
    {
        $inv = $this->inventario($llegada, $salida, $excluirReservaId);

        foreach ($inv as &$datos) {
            $datos['precio_primera_min']       = null;
            $datos['precio_primera_promo_min'] = null;
        }
        unset($datos);

        return $inv;
    }

    /**
     * Habitaciones con ventana a la calle libres en el rango pedido.
     *
     * La ventana a la calle NO es un tipo de habitacion: es un atributo de
     * la habitacion (hoy solo la 307). Por eso no sale de inventario(), que
     * razona por tipo, sino de aqui: hace falta saber si queda libre esa
     * habitacion CONCRETA, no si queda alguna estandar.
     *
     * Solo cuenta los bloqueos que senalan una habitacion concreta (una
     * estancia en curso, o una reserva con habitacion_id fijada). Las
     * reservas que solo apartan un tipo no pueden descartar una ventana en
     * particular, asi que no se restan aqui: de que el tipo no este agotado
     * ya se encarga inventario(), y quien vende la ventana tiene que
     * comprobar las dos cosas (ver puedeVenderVentana()).
     *
     * @return array{capacidad:int, libres:int, recargo:float, ids:list<int>, numeros:list<string>, por_tipo:array<string, array{libres:int, ids:list<int>, numeros:list<string>}>}
     */
    public function ventanaCalle(Carbon $llegada, Carbon $salida, ?int $excluirReservaId = null): array
    {
        $recargo = (float) config('reservas.recargo_ventana_calle', 0);
        $habs    = $this->habitacionesVendibles()->where('ventana_calle', true);
        $vacio   = ['capacidad' => $habs->count(), 'libres' => 0, 'recargo' => $recargo,
                    'ids' => [], 'numeros' => [], 'por_tipo' => []];

        // Con el recargo en cero no hay nada que ofrecer: apagar la opcion es
        // justamente poner RESERVAS_RECARGO_VENTANA=0.
        if ($habs->isEmpty() || $recargo <= 0) {
            return $vacio;
        }

        $incluyeHoy  = $llegada->lte(Carbon::today());
        $porEstancia = $this->bloqueadasPorEstancia($llegada, $salida);
        $porReserva  = $this->reservasSolapadas($llegada, $salida, $excluirReservaId)
            ->pluck('habitacion_id')->filter()->all();

        $bloqueadas = array_flip(array_merge($porEstancia, $porReserva));

        $libres = $habs->reject(fn ($h) => ($incluyeHoy && in_array($h->estado, self::ESTADOS_TRANSITORIOS, true))
            || isset($bloqueadas[$h->id]));

        return [
            'capacidad' => $habs->count(),
            'libres'    => $libres->count(),
            'recargo'   => $recargo,
            'ids'       => $libres->pluck('id')->values()->all(),
            'numeros'   => $libres->pluck('numero')->values()->all(),
            'por_tipo'  => $libres->groupBy('tipo')->map(fn ($g) => [
                'libres'  => $g->count(),
                'ids'     => $g->pluck('id')->values()->all(),
                'numeros' => $g->pluck('numero')->values()->all(),
            ])->all(),
        ];
    }

    /**
     * Habitacion con ventana a la calle que se le puede fijar a una reserva
     * de $tipo en ese rango, o null si no hay ninguna vendible.
     *
     * Exige las dos condiciones a la vez, y por eso existe este metodo en vez
     * de dejar la comprobacion suelta en el controlador:
     *   1. que la habitacion concreta este libre (ventanaCalle), y
     *   2. que al tipo le quede al menos una unidad libre (inventario), que es
     *      lo que cubre las reservas que solo apartan un tipo sin habitacion.
     *
     * Con las dos se cumple: si al tipo le queda >= 1 libre y la ventana es
     * una de las libres, fijarla deja el resto del cupo intacto para la
     * demanda sin habitacion asignada. No hay sobreventa posible.
     */
    public function ventanaAsignable(string $tipo, Carbon $llegada, Carbon $salida, ?int $excluirReservaId = null): ?int
    {
        $ventana = $this->ventanaCalle($llegada, $salida, $excluirReservaId);

        if ($ventana['libres'] < 1) {
            return null;
        }

        $delTipo = $ventana['por_tipo'][$tipo]['ids'] ?? [];

        if ($delTipo === []) {
            return null;
        }

        // La ventana ya no comparte cupo con su tipo (inventarioDesdeColecciones
        // la deja fuera): basta con que esa habitación concreta esté libre.
        return (int) $delTipo[0];
    }

    /** Si la promo de la primera noche esta activa (config, apagable por .env).
     *  Ya NO afecta al canal publico: inventarioPublico() ignora el recargo,
     *  asi que no hay nada que descontar. Queda solo para caminos internos. */
    public function promoPrimeraNocheActiva(): bool
    {
        return (bool) config('promociones.primera_noche.activo', false);
    }

    /** Monto del descuento de la promo, o 0 si esta apagada. */
    public function descuentoPrimeraNoche(): float
    {
        return $this->promoPrimeraNocheActiva()
            ? max(0, (float) config('promociones.primera_noche.monto', 0))
            : 0.0;
    }

    /**
     * Vista agregada para consumo publico (web de marketing): label,
     * descripcion, pax, precio_desde y disponibles reales "ahora mismo"
     * (ventana de 1 dia desde hoy), solo para tipos con stock vendible.
     *
     * @return list<array{tipo:string,label:string,descripcion:string,pax:int,precio_desde:float,disponibles:int}>
     */
    public function paraWeb(): array
    {
        // Canal publico: sin recargo de primera noche.
        $inv     = $this->inventarioPublico(Carbon::today(), Carbon::tomorrow());
        $ocultos = $this->tiposOcultosManualmente();

        $tipos = [];
        foreach ($this->tiposMeta as $key => $meta) {
            if (! isset($inv[$key]) || $inv[$key]['capacidad'] === 0) {
                continue;
            }
            if (in_array($key, $ocultos, true)) {
                continue;
            }

            $tipos[] = [
                'tipo'         => $key,
                'label'        => $meta['label'],
                'descripcion'  => $meta['desc'],
                'pax'          => $meta['pax'],
                'precio_desde' => $inv[$key]['precio_min'],
                'disponibles'  => $inv[$key]['libres'],
            ];
        }

        return $tipos;
    }

    /**
     * Tipos ocultados manualmente por un administrador desde la torre de
     * control (independiente del stock real: un tipo con habitaciones
     * vendibles puede seguir oculto si asi se decidio, p.ej. en renovacion).
     *
     * @return list<string>
     */
    public function tiposOcultosManualmente(): array
    {
        return WebTipoOverride::where('oculto', true)->pluck('tipo')->all();
    }

    /**
     * Overrides manuales existentes, indexados por tipo, para que la torre
     * de control muestre quien oculto un tipo y cuando.
     *
     * @return array<string, WebTipoOverride>
     */
    public function overridesPorTipo(): array
    {
        return WebTipoOverride::all()->keyBy('tipo')->all();
    }

    /**
     * Total de una estadia con precio escalonado.
     *
     * La primera noche puede costar distinto (precio_primera_noche); de la
     * segunda en adelante se cobra precio_noche. Si no hay recargo, es
     * simplemente precio_noche x noches.
     *
     * Ejemplo con matrimonial (100 la primera, 80 las siguientes):
     *   1 noche  -> 100
     *   3 noches -> 100 + 80 + 80 = 260
     */
    public function totalEstadia(float $precioNoche, ?float $precioPrimera, int $noches): float
    {
        $noches = max(1, $noches);
        $primera = $precioPrimera ?? $precioNoche;

        return round($primera + $precioNoche * ($noches - 1), 2);
    }
}
