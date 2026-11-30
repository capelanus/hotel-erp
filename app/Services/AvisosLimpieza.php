<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Estancia;
use App\Models\Habitacion;
use Carbon\Carbon;

/**
 * Aviso por WhatsApp a limpieza cuando una habitación queda para limpiar
 * (check-out o cambio de habitación).
 *
 * Plantilla que hay que crear y aprobar en WhatsApp Manager (categoría
 * Utilidad, idioma Español), con 4 parámetros en este orden:
 *
 *   Aviso de limpieza: la habitación {{1}} quedó libre a las {{2}} ({{3}}).
 *   Huésped: {{4}}. Por favor, pásala a limpieza cuando puedas.
 *
 * {{1}} número de habitación · {{2}} hora · {{3}} tipo de ingreso y motivo ·
 * {{4}} nombre del huésped.
 */
class AvisosLimpieza
{
    public const PLANTILLA_DEFECTO = 'limpieza_pendiente';

    private const TIPOS = [
        'walkin' => 'walk-in', 'noche_completa' => 'walk-in', 'booking' => 'Booking',
        'taxi' => 'taxi', 'horas' => 'por horas', 'cambio_hab' => 'cambio de hab.',
    ];

    public function __construct(private WhatsappCloud $wa)
    {
    }

    /**
     * Encola un mensaje por cada número de limpieza y trata de enviarlos
     * apenas termina la respuesta al recepcionista (el check-out no espera
     * a Meta). Lo que falle lo reintenta el scheduler.
     */
    public function habitacionParaLimpiar(Habitacion $habitacion, ?Estancia $estancia, string $motivo = 'check-out'): int
    {
        if (! $this->wa->activo()) {
            return 0;
        }
        $destinos = $this->wa->destinosLimpieza();
        if ($destinos->isEmpty()) {
            return 0;
        }

        $tipo = self::TIPOS[$estancia?->tipo_llegada] ?? null;
        $parametros = [
            $habitacion->numero,
            Carbon::now('America/Lima')->format('H:i'),
            trim($motivo . ($tipo ? ' · ' . $tipo : '')),
            $estancia?->cliente?->nombre ?? 'sin nombre',
        ];
        $plantilla = (string) (Ajuste::get('whatsapp_plantilla_limpieza') ?: self::PLANTILLA_DEFECTO);

        $mensajes = $destinos->map(fn ($d) => $this->wa->encolar('limpieza_pendiente', $d, $plantilla, $parametros, [
            'habitacion_id' => $habitacion->id,
            'estancia_id'   => $estancia?->id,
        ]));

        $ids = $mensajes->pluck('id')->all();
        dispatch(function () use ($ids) {
            $wa = app(WhatsappCloud::class);
            \App\Models\MensajeWhatsapp::whereIn('id', $ids)->get()->each(fn ($m) => $wa->enviar($m));
        })->afterResponse();

        return $mensajes->count();
    }
}
