<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoReserva;
use App\Exceptions\TransicionInvalidaException;
use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Services\ReservaLifecycle;
use App\Services\ReservaSeguimientoService;
use App\Support\ReservaPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Lo que n8n necesita del ERP: las listas de seguimiento para disparar sus
 * flujos (recordatorio del día anterior, aviso de adelanto sin pagar, aviso
 * de "no llegó") y una forma de dejar constancia de lo que envió.
 */
class ReservaApiController extends Controller
{
    /** Listas disponibles y de dónde sale cada una. */
    private const LISTAS = [
        'llegan_hoy',
        'sin_adelanto',
        'sin_adelanto_vencido',
        'manana_sin_recordar',
        'paso_la_hora',
        'seguimientos_hoy',
    ];

    public function __construct(
        private ReservaSeguimientoService $seguimiento,
        private ReservaLifecycle $lifecycle,
    ) {
    }

    public function seguimiento(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lista'  => ['nullable', Rule::in(self::LISTAS)],
            'limite' => 'nullable|integer|min:1|max:200',
        ]);

        $limite  = (int) ($data['limite'] ?? 50);
        $pedidas = isset($data['lista']) ? [$data['lista']] : self::LISTAS;

        $listas = [];
        foreach ($pedidas as $nombre) {
            $listas[$nombre] = $this->consulta($nombre)
                ->limit($limite)->get()
                ->map(fn (Reserva $r) => ReservaPayload::datos($r))
                ->values();
        }

        return response()->json([
            'generado_en' => now()->toIso8601String(),
            'contadores'  => $this->seguimiento->contadores(),
            'listas'      => $listas,
        ]);
    }

    public function show(Reserva $reserva): JsonResponse
    {
        return response()->json(['reserva' => ReservaPayload::datos($reserva)]);
    }

    /**
     * Registra en la bitácora lo que n8n hizo (un WhatsApp enviado, una
     * llamada, un email) y opcionalmente marca la reserva como contactada.
     */
    public function bitacora(Request $request, Reserva $reserva): JsonResponse
    {
        $data = $request->validate([
            'canal'                  => ['required', Rule::in(array_keys(config('reservas.canales_seguimiento')))],
            'nota'                   => 'required|string|max:1000',
            'proximo_seguimiento_at' => 'nullable|date',
            'marcar_recordada'       => 'nullable|boolean',
        ]);

        $seguimiento = $this->lifecycle->seguimiento(
            $reserva,
            null,
            $data['canal'],
            $data['nota'],
            isset($data['proximo_seguimiento_at']) ? Carbon::parse($data['proximo_seguimiento_at']) : null
        );

        $marcada = false;
        if (($data['marcar_recordada'] ?? false) && $reserva->estadoEnum()->puedeIrA(EstadoReserva::Recordada)) {
            try {
                $this->lifecycle->transicionar($reserva, EstadoReserva::Recordada, null, 'Contactado por n8n: '.$data['canal']);
                $marcada = true;
            } catch (TransicionInvalidaException) {
                // La reserva cambió de estado mientras n8n trabajaba: la nota
                // ya quedó guardada, que es lo importante.
            }
        }

        return response()->json([
            'ok'               => true,
            'seguimiento_id'   => $seguimiento->id,
            'marcada_recordada'=> $marcada,
            'reserva'          => ReservaPayload::datos($reserva->fresh()),
        ], 201);
    }

    private function consulta(string $lista)
    {
        return match ($lista) {
            'llegan_hoy'           => $this->seguimiento->llegadasHoyQuery()->orderBy('hora_llegada'),
            'sin_adelanto'         => $this->seguimiento->sinAdelantoQuery()->orderBy('fecha_llegada'),
            'sin_adelanto_vencido' => $this->seguimiento->sinAdelantoVencidoQuery()->orderBy('fecha_limite_adelanto'),
            'manana_sin_recordar'  => $this->seguimiento->mananaSinRecordarQuery()->orderBy('hora_llegada'),
            'paso_la_hora'         => $this->seguimiento->porCerrarQuery()->orderBy('fecha_llegada'),
            'seguimientos_hoy'     => $this->seguimiento->seguimientosHoyQuery()->orderBy('proximo_seguimiento_at'),
        };
    }
}
