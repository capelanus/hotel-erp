<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Models\IcalFeed;
use App\Models\Reserva;
use Carbon\Carbon;

/**
 * Convierte los eventos del calendario de un canal externo (Booking.com)
 * en reservas del ERP, y las mantiene en sincronía: lo que desaparece del
 * feed se cancela, lo que cambia de fechas se actualiza.
 *
 * Antes cada evento era solo una fila en ical_bloqueos que restaba cupo sin
 * más; como reserva se ve en la bandeja, en el calendario y en el historial,
 * y bloquea disponibilidad por el mismo camino que todas las demás (sin
 * doble conteo).
 */
class IcalReservas
{
    private const EMPRESA = 1;

    /** Textos con los que Booking marca un bloqueo sin nombre de huésped. */
    private const GENERICOS = ['CLOSED', 'NOT AVAILABLE', 'UNAVAILABLE', 'BLOCKED', 'RESERVED', 'BUSY'];

    public function __construct(
        private ReservaLifecycle $lifecycle,
        private TarifarioService $tarifario,
    ) {
    }

    /**
     * @param  list<array{uid:string,inicio:Carbon,fin:Carbon,resumen:?string}>  $eventos
     * @return array{creadas:int, actualizadas:int, canceladas:int, conservadas:int}
     */
    public function sincronizar(IcalFeed $feed, array $eventos): array
    {
        $resumen = ['creadas' => 0, 'actualizadas' => 0, 'canceladas' => 0, 'conservadas' => 0];
        $uids    = [];

        foreach ($eventos as $evento) {
            $uids[] = $evento['uid'];
            $noches = max(1, (int) $evento['inicio']->diffInDays($evento['fin']));
            $reserva = Reserva::where('ical_uid', $evento['uid'])->first();

            if (! $reserva) {
                $this->crear($feed, $evento, $noches);
                $resumen['creadas']++;
                continue;
            }

            // Ya llegó o ya se canceló a mano: el feed no manda sobre eso.
            if (! $reserva->esActiva()) {
                $resumen['conservadas']++;
                continue;
            }

            if ($this->actualizarSiCambio($reserva, $evento, $noches)) {
                $resumen['actualizadas']++;
            } else {
                $resumen['conservadas']++;
            }
        }

        $resumen['canceladas'] = $this->cancelarDesaparecidas($feed, $uids);

        return $resumen;
    }

    /** Al borrar un feed se cierran las reservas que había traído. */
    public function cancelarTodasDelFeed(IcalFeed $feed): int
    {
        return $this->cancelarDesaparecidas($feed, []);
    }

    /* ── Internas ───────────────────────────────────────────────── */

    private function crear(IcalFeed $feed, array $evento, int $noches): Reserva
    {
        [$precioNoche, $precioPrimera] = $this->preciosDeLista($feed->tipo);

        $reserva = Reserva::create([
            'empresa_id'           => self::EMPRESA,
            'tipo_habitacion'      => $feed->tipo,
            'nombre_huesped'       => $this->nombreDesde($evento['resumen']),
            'num_pax'              => 1,
            'fecha_reserva'        => Carbon::today('America/Lima')->toDateString(),
            'hora_reserva'         => Carbon::now('America/Lima')->format('H:i:s'),
            'fecha_llegada'        => $evento['inicio']->toDateString(),
            'hora_llegada'         => '14:00:00',
            'noches'               => $noches,
            'precio_noche'         => $precioNoche,
            'precio_primera_noche' => $precioPrimera,
            'total'                => $this->tarifario->totalEstadia($precioNoche, $precioPrimera, $noches),
            'adelanto'             => 0,
            'estado'               => EstadoReserva::Confirmada->value,
            'origen'               => Reserva::ORIGEN_BOOKING,
            'ical_uid'             => $evento['uid'],
            'notas_huesped'        => 'Entró por el calendario de Booking.com. El importe real lo liquida el canal; '
                . 'aquí figura el precio de lista solo como referencia.',
        ]);

        $this->lifecycle->registrarCreacion($reserva, null, [
            'ical_uid' => $evento['uid'],
            'feed'     => $feed->tipo,
        ]);

        return $reserva;
    }

    private function actualizarSiCambio(Reserva $reserva, array $evento, int $noches): bool
    {
        $mismaFecha = $reserva->fecha_llegada->isSameDay($evento['inicio']);
        if ($mismaFecha && (int) $reserva->noches === $noches) {
            return false;
        }

        $antes = sprintf('%s · %d noche%s', $reserva->fecha_llegada->format('d/m/Y'), $reserva->noches, $reserva->noches == 1 ? '' : 's');

        [$precioNoche, $precioPrimera] = $this->preciosDeLista($reserva->tipo_habitacion);
        $reserva->update([
            'fecha_llegada' => $evento['inicio']->toDateString(),
            'noches'        => $noches,
            'total'         => $this->tarifario->totalEstadia($precioNoche, $precioPrimera, $noches),
        ]);

        $despues = sprintf('%s · %d noche%s', $evento['inicio']->format('d/m/Y'), $noches, $noches == 1 ? '' : 's');
        $this->lifecycle->seguimiento($reserva, null, 'sistema', "Booking.com cambió las fechas: {$antes} → {$despues}");

        return true;
    }

    /** @param  list<string>  $uidsVigentes */
    private function cancelarDesaparecidas(IcalFeed $feed, array $uidsVigentes): int
    {
        $huerfanas = Reserva::where('empresa_id', self::EMPRESA)
            ->whereNotNull('ical_uid')
            ->where('tipo_habitacion', $feed->tipo)
            ->activas()
            ->when($uidsVigentes !== [], fn ($q) => $q->whereNotIn('ical_uid', $uidsVigentes))
            ->with('abonos')
            ->get();

        $canceladas = 0;
        foreach ($huerfanas as $reserva) {
            // Si alguien registró dinero sobre ella, no se cierra sola: que
            // recepción decida qué hacer con ese abono.
            if ($reserva->total_abonado > 0) {
                $this->lifecycle->seguimiento($reserva, null, 'sistema',
                    'Desapareció del calendario de Booking.com, pero tiene dinero abonado: revisar y cerrar a mano.');
                continue;
            }

            $this->lifecycle->cancelar($reserva, false, null, 'Retirada del calendario de Booking.com');
            $canceladas++;
        }

        return $canceladas;
    }

    /** @return array{0: float, 1: float|null} */
    private function preciosDeLista(string $tipo): array
    {
        $habitaciones = $this->tarifario->habitacionesVendibles()->where('tipo', $tipo);

        $precioNoche   = (float) ($habitaciones->min('precio_noche') ?? 0);
        $precioPrimera = $habitaciones->whereNotNull('precio_primera_noche')->min('precio_primera_noche');

        return [$precioNoche, $precioPrimera !== null ? (float) $precioPrimera : null];
    }

    /** Booking manda "CLOSED - Not available" cuando no comparte el nombre. */
    private function nombreDesde(?string $resumen): string
    {
        $limpio = trim((string) $resumen);
        if ($limpio === '') {
            return 'Booking.com';
        }

        $mayus = mb_strtoupper($limpio);
        foreach (self::GENERICOS as $generico) {
            if (str_contains($mayus, $generico)) {
                return 'Booking.com';
            }
        }

        return mb_substr($limpio, 0, 200);
    }
}
