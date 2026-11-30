<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Models\Reserva;
use App\Support\Nombre;
use App\Support\Telefono;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Empareja lo que escribe recepción (DNI, teléfono, nombre) con reservas
 * vivas, tanto para ofrecer "check-in desde la reserva" como para avisar
 * de duplicados al crear una reserva nueva.
 */
class ReservaCoincidencias
{
    private const EMPRESA = 1;

    /** Reservas que esperan a este huésped hoy (±1 día). Incluye no-show por si llega tarde. */
    public function paraCheckin(?string $documento, ?string $telefono, ?string $nombre, ?Carbon $hoy = null): Collection
    {
        if (! $this->hayAlgoQueBuscar($documento, $telefono, $nombre)) {
            return collect();
        }
        $hoy = ($hoy ?? Carbon::today('America/Lima'))->copy()->startOfDay();

        return Reserva::where('empresa_id', self::EMPRESA)
            ->whereIn('estado', array_merge(EstadoReserva::activos(), [EstadoReserva::NoShow->value]))
            ->whereBetween('fecha_llegada', [$hoy->copy()->subDay()->toDateString(), $hoy->copy()->addDay()->toDateString()])
            ->with('abonos')
            ->orderBy('fecha_llegada')->orderBy('hora_llegada')
            ->get()
            ->filter(fn (Reserva $r) => $this->calza($r, $documento, $telefono, $nombre))
            ->values();
    }

    /**
     * Reservas activas del mismo huésped (DNI o teléfono) cuyas fechas se
     * cruzan con la nueva, o con el mismo nombre y la misma llegada.
     */
    public function duplicados(?string $documento, ?string $telefono, ?string $nombre, Carbon $llegada, int $noches, ?int $excluirId = null): Collection
    {
        if (! $this->hayAlgoQueBuscar($documento, $telefono, $nombre)) {
            return collect();
        }
        $llegada = $llegada->copy()->startOfDay();
        $salida  = $llegada->copy()->addDays(max(1, $noches));

        return Reserva::where('empresa_id', self::EMPRESA)
            ->activas()
            ->when($excluirId, fn ($q) => $q->where('id', '!=', $excluirId))
            ->where('fecha_llegada', '<', $salida->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL noches DAY) > ?', [$llegada->toDateString()])
            ->with('abonos')
            ->get()
            ->filter(function (Reserva $r) use ($documento, $telefono, $nombre, $llegada) {
                if ($this->mismoDocumento($r, $documento) || $this->mismoTelefono($r, $telefono)) {
                    return true;
                }
                return $nombre && $r->fecha_llegada->isSameDay($llegada) && Nombre::coinciden($nombre, $r->nombre_huesped);
            })
            ->values();
    }

    public function calza(Reserva $r, ?string $documento, ?string $telefono, ?string $nombre): bool
    {
        return $this->mismoDocumento($r, $documento)
            || $this->mismoTelefono($r, $telefono)
            || ($nombre && Nombre::coinciden($nombre, $r->nombre_huesped));
    }

    public function motivo(Reserva $r, ?string $documento, ?string $telefono, ?string $nombre): string
    {
        if ($this->mismoDocumento($r, $documento)) {
            return 'documento';
        }
        if ($this->mismoTelefono($r, $telefono)) {
            return 'telefono';
        }
        return 'nombre';
    }

    private function mismoDocumento(Reserva $r, ?string $documento): bool
    {
        $doc = $this->limpiarDoc($documento);
        return $doc !== '' && $this->limpiarDoc($r->documento_huesped) === $doc;
    }

    private function mismoTelefono(Reserva $r, ?string $telefono): bool
    {
        $suf = Telefono::sufijo($telefono);
        return $suf !== null && Telefono::sufijo($r->telefono_huesped) === $suf;
    }

    private function limpiarDoc(?string $doc): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) $doc));
    }

    private function hayAlgoQueBuscar(?string $documento, ?string $telefono, ?string $nombre): bool
    {
        return $this->limpiarDoc($documento) !== ''
            || Telefono::sufijo($telefono) !== null
            || count(Nombre::tokens($nombre)) > 0;
    }
}
