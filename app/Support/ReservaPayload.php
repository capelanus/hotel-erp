<?php

namespace App\Support;

use App\Models\Reserva;

/**
 * Forma en la que una reserva sale del ERP hacia fuera (webhooks y API).
 * Una sola función para que n8n reciba exactamente lo mismo por los dos
 * caminos y no haya que mantener dos formatos.
 */
class ReservaPayload
{
    public static function datos(Reserva $reserva): array
    {
        $reserva->loadMissing(['habitacion', 'abonos', 'atendidoPor']);

        return [
            'id'             => $reserva->id,
            'estado'         => $reserva->estado,
            'estado_label'   => $reserva->estadoEnum()->label(),
            'origen'         => $reserva->origen,
            'origen_label'   => $reserva->origenLabel(),
            'de_canal_externo' => $reserva->esDeCanalExterno(),

            'huesped' => [
                'nombre'    => $reserva->nombre_huesped,
                'telefono'  => $reserva->telefono_huesped,
                'whatsapp'  => Telefono::paraWhatsapp(Telefono::normalizar($reserva->telefono_huesped)),
                'email'     => $reserva->email_huesped,
                'documento' => $reserva->documento_huesped,
                'pax'       => (int) $reserva->num_pax,
            ],

            'estadia' => [
                'fecha_llegada' => $reserva->fecha_llegada->toDateString(),
                'hora_llegada'  => substr((string) $reserva->hora_llegada, 0, 5),
                'llegada_at'    => $reserva->llegada_at->toIso8601String(),
                'fecha_salida'  => $reserva->fecha_salida->toDateString(),
                'noches'        => (int) $reserva->noches,
                'tipo'          => $reserva->tipo_habitacion,
                'habitacion'    => $reserva->habitacion?->numero,
            ],

            'dinero' => [
                'total'      => round((float) $reserva->total, 2),
                'abonado'    => round($reserva->total_abonado, 2),
                'por_pagar'  => round($reserva->por_pagar, 2),
                'moneda'     => 'PEN',
                'fecha_limite_adelanto' => $reserva->fecha_limite_adelanto?->toIso8601String(),
            ],

            'seguimiento' => [
                'recordada_at'           => $reserva->recordada_at?->toIso8601String(),
                'proximo_seguimiento_at' => $reserva->proximo_seguimiento_at?->toIso8601String(),
                'no_show_at'             => $reserva->no_show_at?->toIso8601String(),
                'cancelada_at'           => $reserva->cancelada_at?->toIso8601String(),
                'motivo_cancelacion'     => $reserva->motivo_cancelacion,
            ],

            'notas'     => $reserva->notas_huesped,
            'atendio'   => $reserva->atendidoPor?->nombre,
            'creada_en' => $reserva->created_at?->toIso8601String(),
            'url'       => url('/reservas/'.$reserva->id),
        ];
    }
}
