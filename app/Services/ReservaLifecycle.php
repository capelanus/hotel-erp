<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Exceptions\SinDisponibilidadException;
use App\Exceptions\TransicionInvalidaException;
use App\Models\AbonoReserva;
use App\Models\Estancia;
use App\Models\Gasto;
use App\Models\Historial;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\ReservaSeguimiento;
use App\Models\ReservaTransicion;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Único punto por el que una reserva cambia de estado o mueve su dinero.
 * Lo usan el ERP, el motor web, el job nocturno y (más adelante) iCal/API.
 */
class ReservaLifecycle
{
    private const METODO_LEGADO = [
        'yape' => 'yape_plin', 'plin' => 'yape_plin',
        'transferencia' => 'transferencia', 'efectivo' => 'efectivo',
    ];

    public function __construct(
        private TarifarioService $tarifario,
        private Webhooks $webhooks,
    ) {
    }

    /* ── Transiciones ───────────────────────────────────────────── */

    public function registrarCreacion(Reserva $reserva, ?Usuario $por = null, array $meta = []): void
    {
        ReservaTransicion::create([
            'reserva_id' => $reserva->id,
            'de'         => null,
            'a'          => $reserva->estado,
            'usuario_id' => $por?->id,
            'meta'       => $meta ?: null,
            'created_at' => now(),
        ]);

        $this->webhooks->emitir('reserva.creada', $reserva, array_filter([
            'registrada_por' => $por?->nombre,
            'meta'           => $meta ?: null,
        ]));
    }

    public function transicionar(Reserva $reserva, EstadoReserva $a, ?Usuario $por = null, ?string $motivo = null, array $meta = []): Reserva
    {
        $de = $reserva->estadoEnum();
        if (! $de->puedeIrA($a)) {
            throw new TransicionInvalidaException(
                "La reserva #{$reserva->id} está «{$de->label()}» y no puede pasar a «{$a->label()}»."
            );
        }

        $campos = ['estado' => $a->value];
        if ($a === EstadoReserva::Recordada) {
            $campos['recordada_at'] = now();
        } elseif ($a === EstadoReserva::NoShow) {
            $campos['no_show_at'] = now();
        } elseif ($a->esCancelada()) {
            $campos['cancelada_at']       = now();
            $campos['motivo_cancelacion'] = $motivo;
        }
        $reserva->update($campos);

        ReservaTransicion::create([
            'reserva_id' => $reserva->id,
            'de'         => $de->value,
            'a'          => $a->value,
            'usuario_id' => $por?->id,
            'motivo'     => $motivo,
            'meta'       => $meta ?: null,
            'created_at' => now(),
        ]);

        Historial::log(
            $this->accionHistorial($a),
            trim("Reserva #{$reserva->id} {$reserva->nombre_huesped}: {$de->label()} → {$a->label()}" . ($motivo ? " · {$motivo}" : '')),
            'Reserva',
            $reserva->id
        );

        if ($evento = $this->eventoWebhook($a)) {
            $this->webhooks->emitir($evento, $reserva, array_filter([
                'estado_anterior' => $de->value,
                'motivo'          => $motivo,
                'con_cargo'       => $a === EstadoReserva::CanceladaConCargo ?: null,
                'por'             => $por?->nombre,
            ], fn ($v) => $v !== null));
        }

        return $reserva;
    }

    private function eventoWebhook(EstadoReserva $a): ?string
    {
        return match ($a) {
            EstadoReserva::Confirmada        => 'reserva.confirmada',
            EstadoReserva::Llego             => 'reserva.llego',
            EstadoReserva::NoShow            => 'reserva.no_show',
            EstadoReserva::CanceladaConCargo,
            EstadoReserva::CanceladaSinCargo => 'reserva.cancelada',
            default                          => null,
        };
    }

    public function confirmar(Reserva $reserva, ?Usuario $por = null, ?string $motivo = 'Adelanto recibido'): void
    {
        if ($reserva->estadoEnum() === EstadoReserva::Solicitada) {
            $this->transicionar($reserva, EstadoReserva::Confirmada, $por, $motivo);
        }
    }

    public function marcarContactado(Reserva $reserva, ?Usuario $por, string $canal = 'whatsapp', ?string $nota = null, ?Carbon $proximo = null): void
    {
        if (! $reserva->esActiva()) {
            throw new TransicionInvalidaException("La reserva #{$reserva->id} ya no está activa.");
        }
        if ($reserva->estadoEnum()->puedeIrA(EstadoReserva::Recordada)) {
            $this->transicionar($reserva, EstadoReserva::Recordada, $por, $nota);
        }
        $this->seguimiento($reserva, $por, $canal, $nota ?: 'Huésped contactado', $proximo);
    }

    public function marcarNoShow(Reserva $reserva, ?Usuario $por = null, ?string $motivo = null): void
    {
        DB::transaction(function () use ($reserva, $por, $motivo) {
            $this->transicionar($reserva, EstadoReserva::NoShow, $por, $motivo);
            $this->normalizarAbonosLegacy($reserva);
            $reserva->abonos()->sinDestino()->update([
                'destino'    => AbonoReserva::DESTINO_NO_SHOW,
                'destino_at' => now(),
            ]);
        });
        $reserva->unsetRelation('abonos');
    }

    /**
     * Cancela la reserva. Con cargo: los abonos quedan retenidos. Sin cargo:
     * si había dinero cobrado se registra su devolución como gasto del turno
     * de quien cancela, para que ningún adelanto quede en el aire.
     *
     * El dinero solo se devuelve hasta 24 horas antes del check-in. Pasado
     * ese plazo recepción no puede cancelar sin cargo una reserva con
     * adelanto; solo administración puede hacer la excepción.
     */
    public function cancelar(Reserva $reserva, bool $conCargo, ?Usuario $por = null, ?string $motivo = null): void
    {
        $this->normalizarAbonosLegacy($reserva);
        $pendientes = $reserva->abonos()->sinDestino()->get();
        $total      = (float) $pendientes->sum('monto');

        if (! $conCargo && $total > 0 && ! $por) {
            throw new \DomainException('Devolver un adelanto requiere un usuario que registre la devolución.');
        }

        if (! $conCargo && $total > 0 && ! $reserva->puedeCancelarGratis() && $por->rol !== 'admin') {
            throw new \DomainException(
                'El plazo de devolución venció el ' . $reserva->cancelacion_gratuita_hasta->format('d/m/Y \\a \\l\\a\\s H:i')
                . ' (24 horas antes del check-in). Cancela con cargo: el adelanto queda retenido. '
                . 'Solo administración puede autorizar una devolución fuera de plazo.'
            );
        }

        DB::transaction(function () use ($reserva, $conCargo, $por, $motivo, $pendientes, $total) {
            $this->transicionar(
                $reserva,
                $conCargo ? EstadoReserva::CanceladaConCargo : EstadoReserva::CanceladaSinCargo,
                $por,
                $motivo
            );

            if ($pendientes->isEmpty()) {
                return;
            }

            if ($conCargo) {
                AbonoReserva::whereIn('id', $pendientes->pluck('id'))->update([
                    'destino'    => AbonoReserva::DESTINO_CON_CARGO,
                    'destino_at' => now(),
                ]);
                return;
            }

            Gasto::create([
                'empresa_id'  => $reserva->empresa_id ?: 1,
                'usuario_id'  => $por->id,
                'categoria'   => 'devolucion_reserva',
                'descripcion' => "Devolución adelanto reserva #{$reserva->id} — {$reserva->nombre_huesped}",
                'monto'       => $total,
                'fecha'       => today()->toDateString(),
            ]);
            AbonoReserva::whereIn('id', $pendientes->pluck('id'))->update([
                'destino'    => AbonoReserva::DESTINO_DEVUELTO,
                'destino_at' => now(),
            ]);
            Historial::log('reserva_devolucion', "Devolución S/ " . number_format($total, 2) . " reserva #{$reserva->id} {$reserva->nombre_huesped}", 'Reserva', $reserva->id);
        });
        $reserva->unsetRelation('abonos');
    }

    /**
     * Cierra la reserva porque su dinero pasó a ser una noche guardada.
     *
     * No es una cancelación normal: no hay devolución (no se crea gasto) ni
     * retención (el hotel queda debiendo una estadía). Los abonos se apuntan
     * al destino noche_guardada, así el dinero sigue trazado y no aparece dos
     * veces cuando el crédito se canjee.
     */
    public function convertirEnNocheGuardada(Reserva $reserva, int $nocheGuardadaId, ?Usuario $por = null, ?string $motivo = null): void
    {
        $this->normalizarAbonosLegacy($reserva);
        $pendientes = $reserva->abonos()->sinDestino()->get();

        DB::transaction(function () use ($reserva, $nocheGuardadaId, $por, $motivo, $pendientes) {
            $this->transicionar(
                $reserva,
                EstadoReserva::CanceladaSinCargo,
                $por,
                $motivo ?: 'Convertida en noche guardada #' . $nocheGuardadaId
            );

            if ($pendientes->isNotEmpty()) {
                AbonoReserva::whereIn('id', $pendientes->pluck('id'))->update([
                    'destino'    => AbonoReserva::DESTINO_NOCHE_GUARDADA,
                    'destino_at' => now(),
                ]);
            }

            Historial::log(
                'reserva_noche_guardada',
                "Reserva #{$reserva->id} {$reserva->nombre_huesped} → noche guardada #{$nocheGuardadaId}",
                'Reserva',
                $reserva->id
            );
        });

        $reserva->unsetRelation('abonos');
    }

    public function reprogramar(Reserva $reserva, Carbon $fecha, string $hora, int $noches, ?Usuario $por = null, ?string $motivo = null, bool $forzar = false): void
    {
        if (! $reserva->esActiva()) {
            throw new TransicionInvalidaException("La reserva #{$reserva->id} ya no está activa y no se puede reprogramar.");
        }
        $noches  = max(1, $noches);
        $fecha   = $fecha->copy()->startOfDay();
        $salida  = $fecha->copy()->addDays($noches);

        if ($reserva->tipo_habitacion && ! $forzar) {
            $inv    = $this->tarifario->inventario($fecha, $salida, $reserva->id);
            $libres = $inv[$reserva->tipo_habitacion]['libres'] ?? 0;
            if ($libres < 1) {
                throw new SinDisponibilidadException('No hay habitación de ese tipo libre para las nuevas fechas.');
            }
        }

        $antes = sprintf('%s %s · %d noche%s',
            $reserva->fecha_llegada->format('d/m/Y'), substr((string) $reserva->hora_llegada, 0, 5),
            $reserva->noches, $reserva->noches == 1 ? '' : 's');

        $campos = [
            'fecha_llegada' => $fecha->toDateString(),
            'hora_llegada'  => strlen($hora) === 5 ? $hora . ':00' : $hora,
            'noches'        => $noches,
        ];
        if ($noches !== (int) $reserva->noches) {
            // Con la tarifa base de la reserva y las temporadas de las nuevas
            // fechas: si las noches nuevas caen en temporada, se cobran así.
            $campos['total'] = app(TarifaDiaria::class)->cotizar(
                $reserva->habitacion?->tipo ?? (string) $reserva->tipo_habitacion,
                $fecha,
                $noches,
                (float) $reserva->precio_noche,
                $reserva->precio_primera_noche !== null ? (float) $reserva->precio_primera_noche : null
            )['total'];
            // El descuento de un código web se mantiene al cambiar las noches.
            if ((float) $reserva->descuento_porcentaje > 0) {
                $descuento = round($campos['total'] * (float) $reserva->descuento_porcentaje / 100, 2);
                $campos['descuento_monto'] = $descuento;
                $campos['total'] = round($campos['total'] - $descuento, 2);
            }
        }
        $reserva->update($campos);

        $despues = sprintf('%s %s · %d noche%s', $fecha->format('d/m/Y'), substr($campos['hora_llegada'], 0, 5), $noches, $noches == 1 ? '' : 's');
        $nota    = "Reprogramada: {$antes} → {$despues}" . ($motivo ? " · {$motivo}" : '');
        $this->seguimiento($reserva, $por, 'sistema', $nota);
        Historial::log('reserva_reprogramada', "Reserva #{$reserva->id} {$reserva->nombre_huesped}: {$antes} → {$despues}", 'Reserva', $reserva->id);
    }

    /* ── Check-in ───────────────────────────────────────────────── */

    /**
     * Vincula la estancia recién creada con la reserva, la pasa a «llego»
     * y aplica cada abono como pago previo de la estancia (exactamente una vez).
     */
    public function registrarLlegada(Reserva $reserva, Estancia $estancia, ?Usuario $por = null): void
    {
        DB::transaction(function () use ($reserva, $estancia, $por) {
            $this->transicionar($reserva, EstadoReserva::Llego, $por, null, [
                'estancia_id'   => $estancia->id,
                'habitacion_id' => $estancia->habitacion_id,
            ]);
            $reserva->update([
                'estancia_id'   => $estancia->id,
                'cliente_id'    => $estancia->cliente_id,
                'habitacion_id' => $reserva->habitacion_id ?: $estancia->habitacion_id,
            ]);
            $estancia->update(['reserva_id' => $reserva->id]);
            $this->aplicarAbonos($reserva, $estancia);
        });
        $reserva->unsetRelation('abonos');
    }

    /**
     * Saneamiento de datos históricos: vincula una reserva vencida con la
     * estancia que ya se creó a mano en su momento. No genera pagos (el
     * monto_cancelado de esa estancia ya se cerró en su día); solo cierra el
     * ciclo y marca los abonos como aplicados.
     */
    public function vincularHistorico(Reserva $reserva, Estancia $estancia, ?string $motivo = null): void
    {
        DB::transaction(function () use ($reserva, $estancia, $motivo) {
            $this->transicionar($reserva, EstadoReserva::Llego, null, $motivo, [
                'estancia_id' => $estancia->id, 'historico' => true,
            ]);
            $reserva->update([
                'estancia_id'   => $estancia->id,
                'cliente_id'    => $estancia->cliente_id,
                'habitacion_id' => $reserva->habitacion_id ?: $estancia->habitacion_id,
            ]);
            if (! $estancia->reserva_id) {
                $estancia->update(['reserva_id' => $reserva->id]);
            }
            $this->normalizarAbonosLegacy($reserva);
            // Si venía de no_show, su adelanto estaba retenido: ahora sabemos
            // que el huésped sí llegó, así que pasa a la estadía. Lo devuelto
            // o retenido por cancelación no se toca.
            $reserva->abonos()
                ->where(fn ($q) => $q->whereNull('destino')->orWhere('destino', AbonoReserva::DESTINO_NO_SHOW))
                ->update([
                    'destino'    => AbonoReserva::DESTINO_ESTANCIA,
                    'destino_at' => now(),
                ]);
        });
        $reserva->unsetRelation('abonos');
    }

    public function registrarCheckinIgnorado(Reserva $reserva, Estancia $estancia, ?Usuario $por = null): void
    {
        $estancia->loadMissing(['cliente', 'habitacion']);
        $quien = $por?->nombre ?? 'recepción';
        $nota  = sprintf('Check-in de %s en hab. %s creado SIN vincular a esta reserva. Lo ignoró: %s.',
            $estancia->cliente?->nombre ?? '—', $estancia->habitacion?->numero ?? $estancia->habitacion_id, $quien);
        $this->seguimiento($reserva, $por, 'sistema', $nota);
        Historial::log('reserva_checkin_ignorado', "Reserva #{$reserva->id} {$reserva->nombre_huesped} ignorada en check-in por {$quien}", 'Reserva', $reserva->id);
    }

    /* ── Dinero ─────────────────────────────────────────────────── */

    public function agregarAbono(Reserva $reserva, float $monto, string $metodo, ?string $notas, ?Usuario $por): AbonoReserva
    {
        if (! $reserva->esActiva()) {
            throw new TransicionInvalidaException("No se pueden agregar abonos a una reserva «{$reserva->estadoEnum()->label()}».");
        }
        $this->normalizarAbonosLegacy($reserva);

        $abono = AbonoReserva::create([
            'reserva_id'  => $reserva->id,
            'usuario_id'  => $por?->id,
            'monto'       => $monto,
            'metodo_pago' => $metodo,
            'notas'       => $notas,
        ]);
        $reserva->update(['adelanto' => $reserva->abonos()->sum('monto')]);
        $reserva->unsetRelation('abonos');

        Historial::log('abono_reserva', 'Abono S/ ' . number_format($monto, 2) . " en reserva #{$reserva->id} {$reserva->nombre_huesped}", 'Reserva', $reserva->id);

        $this->webhooks->emitir('reserva.adelanto_registrado', $reserva, array_filter([
            'monto'       => round($monto, 2),
            'metodo_pago' => $metodo,
            'notas'       => $notas,
            'por'         => $por?->nombre,
        ]));

        $this->confirmar($reserva, $por);

        return $abono;
    }

    /**
     * Reservas antiguas guardaban el adelanto solo en reservas.adelanto.
     * Antes de mover dinero se materializa como fila de abono.
     */
    public function normalizarAbonosLegacy(Reserva $reserva): void
    {
        if ((float) $reserva->adelanto <= 0 || $reserva->abonos()->exists()) {
            return;
        }
        AbonoReserva::create([
            'reserva_id'  => $reserva->id,
            'usuario_id'  => $reserva->atendido_por_id,
            'monto'       => $reserva->adelanto,
            'metodo_pago' => self::METODO_LEGADO[$reserva->metodo_adelanto] ?? 'efectivo',
            'notas'       => 'Abono inicial',
            'created_at'  => $reserva->created_at,
            'updated_at'  => $reserva->created_at,
        ]);
        $reserva->unsetRelation('abonos');
    }

    private function aplicarAbonos(Reserva $reserva, Estancia $estancia): void
    {
        $this->normalizarAbonosLegacy($reserva);

        $abonos = $reserva->abonos()
            ->whereNull('pago_id')
            ->where(fn ($q) => $q->whereNull('destino')->orWhere('destino', '!=', AbonoReserva::DESTINO_DEVUELTO))
            ->get();

        foreach ($abonos as $abono) {
            $pago = Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => $abono->usuario_id,
                'metodo_pago'      => $abono->metodo_pago,
                'monto'            => $abono->monto,
                'tipo'             => Pago::TIPO_ABONO_RESERVA,
            ]);
            $abono->update([
                'destino'    => AbonoReserva::DESTINO_ESTANCIA,
                'destino_at' => now(),
                'pago_id'    => $pago->id,
            ]);
        }

        $estancia->recalcularTotalPagado();
    }

    /* ── Bitácora ───────────────────────────────────────────────── */

    public function seguimiento(Reserva $reserva, ?Usuario $por, string $canal, string $nota, ?Carbon $proximo = null): ReservaSeguimiento
    {
        $seg = ReservaSeguimiento::create([
            'reserva_id' => $reserva->id,
            'usuario_id' => $por?->id,
            'canal'      => $canal,
            'nota'       => $nota,
        ]);
        if ($proximo !== null) {
            $reserva->update(['proximo_seguimiento_at' => $proximo]);
        }
        if ($canal !== 'sistema') {
            Historial::log('reserva_seguimiento', "Reserva #{$reserva->id} {$reserva->nombre_huesped} · " . ucfirst($canal) . ": " . \Illuminate\Support\Str::limit($nota, 120), 'Reserva', $reserva->id);
        }
        $reserva->unsetRelation('seguimientos');
        return $seg;
    }

    private function accionHistorial(EstadoReserva $a): string
    {
        return match ($a) {
            EstadoReserva::Confirmada        => 'reserva_confirmada',
            EstadoReserva::Recordada         => 'reserva_recordada',
            EstadoReserva::Llego             => 'reserva_checkin',
            EstadoReserva::NoShow            => 'reserva_no_show',
            EstadoReserva::CanceladaConCargo,
            EstadoReserva::CanceladaSinCargo => 'reserva_cancelada',
            EstadoReserva::Solicitada        => 'reserva_creada',
        };
    }
}
