<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Reserva;
use App\Services\TarifaDiaria;

/**
 * Lo que el huésped de la web debe abonar para separar la habitación: el
 * precio de la PRIMERA NOCHE (con su precio de temporada, el descuento del
 * código si usó uno y el recargo por noche de la ventana a la calle). Sin
 * ese abono, su check-in queda sujeto a disponibilidad.
 */
class AdelantoWeb
{
    public static function primeraNoche(Reserva $r): float
    {
        $noche = app(TarifaDiaria::class)->cotizar(
            (string) $r->tipo_habitacion,
            $r->fecha_llegada->copy(),
            1,
            (float) $r->precio_noche,
            $r->precio_primera_noche !== null ? (float) $r->precio_primera_noche : null
        )['total'];

        if ((float) $r->descuento_porcentaje > 0) {
            $noche -= round($noche * (float) $r->descuento_porcentaje / 100, 2);
        }
        if ((float) ($r->recargo_ventana ?? 0) > 0) {
            $noche += (float) $r->recargo_ventana / max(1, (int) $r->noches);
        }

        // Nunca más que lo que cuesta toda la reserva.
        return round(min($noche, (float) $r->total), 2);
    }

    /** Enlace de WhatsApp a recepción con el mensaje ya escrito. */
    public static function whatsapp(Reserva $r, float $monto): string
    {
        $numero = preg_replace('/\D+/', '', (string) Ajuste::get('hotel_telefono', '+51 999 999 999'));
        $texto  = 'Hola, quiero abonar la primera noche de mi reserva ' . $r->token_confirmacion
            . ' (S/ ' . number_format($monto, 2) . ') para separar la habitación. Soy ' . $r->nombre_huesped . '.';

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($texto);
    }
}
