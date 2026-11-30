<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Reserva;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

// El logo que hay en public/ es un wordmark de 202x21 px: a tamaño de
// cabecera sale ilegible y en PDF se vería pixelado, así que el voucher usa
// el nombre tipográfico en vez de la imagen.

/**
 * Voucher de confirmación en PDF: el archivo que recepción le manda al
 * huésped por WhatsApp cuando toma la reserva.
 *
 * Lleva el código grande porque es lo único que el huésped tiene que decir al
 * llegar, y los enlaces de mapa porque la mitad de las llamadas a recepción
 * son para preguntar cómo se llega.
 */
class VoucherReserva
{
    public function __construct(private TarifarioService $tarifario)
    {
    }

    /** @return array<string, mixed> datos que pinta la plantilla */
    public function datos(Reserva $reserva): array
    {
        $reserva->loadMissing(['habitacion', 'abonos', 'atendidoPor']);

        $tipo = $reserva->habitacion?->tipo ?? $reserva->tipo_habitacion;
        $pagado   = (float) $reserva->total_abonado;
        $porPagar = (float) $reserva->por_pagar;

        return [
            'reserva'    => $reserva,
            'codigo'     => $reserva->codigo,
            // El nombre comercial del tipo, el mismo que ve en la web: si no,
            // al huésped le llega "Doble 2 2" en lugar de "Doble (2 camas)".
            'tipoLabel'  => $tipo
                ? ($this->tarifario->tiposMeta[$tipo]['label'] ?? Str::title(str_replace('_', ' ', $tipo)))
                : 'Por asignar',
            'pagado'     => $pagado,
            'porPagar'   => $porPagar,
            'total'      => (float) $reserva->total + (float) ($reserva->early_checkin_cobro ?? 0),
            'salida'     => $reserva->fecha_llegada->copy()->addDays(max(1, (int) $reserva->noches)),
            'direccion'  => Ajuste::direccion(),
            'referencia' => Ajuste::get('hotel_referencia'),
            'telefono'   => Ajuste::telefonoHotel(),
            'mapsUrl'    => Ajuste::mapsUrl(),
            'wazeUrl'    => Ajuste::wazeUrl(),
            'horaCheckin'  => Ajuste::horaCheckin(),
            'horaCheckout' => Ajuste::horaCheckout(),
            'cancelaHasta' => $reserva->cancelacion_gratuita_hasta,
            // Si reservó con menos de 24 h, el plazo ya pasó: el voucher lo dice
            // tal cual en vez de mostrar una fecha límite que ya no sirve.
            'enPlazoDevolucion' => $reserva->puedeCancelarGratis(),
            'emitido'      => now('America/Lima'),
        ];
    }

    /** PDF listo para descargar. */
    public function pdf(Reserva $reserva)
    {
        return Pdf::loadView('reservas.voucher', $this->datos($reserva))
            ->setPaper('a4', 'portrait');
    }

    /** Nombre de archivo que el huésped va a ver en su WhatsApp. */
    public function nombreArchivo(Reserva $reserva): string
    {
        $nombre = Str::of($reserva->nombre_huesped)->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '-')->trim('-');

        return 'Reserva-' . $reserva->codigo . ($nombre->isNotEmpty() ? '-' . $nombre : '') . '.pdf';
    }

}
