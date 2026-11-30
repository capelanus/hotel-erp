<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Notificacion;
use App\Models\Reserva;
use App\Models\WebhookEntrega;
use App\Support\ReservaPayload;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Avisos salientes para n8n. Cada evento se guarda en webhook_entregas y lo
 * despacha el scheduler: así una caída de n8n no frena el ERP ni pierde el
 * aviso, y hay reintentos con espera creciente.
 *
 * El receptor valida la cabecera X-Llama-Signature (HMAC-SHA256 del cuerpo
 * exacto con el secreto de Ajustes). Ver docs/webhooks.md.
 */
class Webhooks
{
    public const EVENTOS = [
        'reserva.creada'              => 'Reserva creada',
        'reserva.confirmada'          => 'Reserva confirmada',
        'reserva.adelanto_registrado' => 'Adelanto registrado',
        'reserva.llego'               => 'Huésped llegó (check-in)',
        'reserva.no_show'             => 'No-show',
        'reserva.cancelada'           => 'Reserva cancelada',
    ];

    private const TIMEOUT = 10;

    public function activo(): bool
    {
        return (bool) Ajuste::get('webhook_url') && (bool) Ajuste::get('webhook_secret');
    }

    public function url(): ?string
    {
        return Ajuste::get('webhook_url');
    }

    public function secreto(): ?string
    {
        return Ajuste::get('webhook_secret');
    }

    public function regenerarSecreto(?string $por = null): string
    {
        $secreto = Str::random(48);
        Ajuste::set('webhook_secret', $secreto, $por);

        return $secreto;
    }

    /** Encola un evento. Devuelve null si los webhooks no están configurados. */
    public function emitir(string $evento, Reserva $reserva, array $extra = []): ?WebhookEntrega
    {
        if (! array_key_exists($evento, self::EVENTOS) || ! $this->activo()) {
            return null;
        }

        return WebhookEntrega::create([
            'uuid'               => (string) Str::uuid(),
            'evento'             => $evento,
            'reserva_id'         => $reserva->id,
            'payload'            => $this->payload($evento, $reserva, $extra),
            'estado'             => WebhookEntrega::PENDIENTE,
            'proximo_intento_at' => now(),
        ]);
    }

    public function payload(string $evento, Reserva $reserva, array $extra = []): array
    {
        return array_filter([
            'evento'     => $evento,
            'ocurrio_en' => now()->toIso8601String(),
            'hotel'      => 'Mi Hostal Hostel',
            'reserva'    => ReservaPayload::datos($reserva),
            'detalle'    => $extra ?: null,
        ], fn ($v) => $v !== null);
    }

    /** Entrega de prueba, para comprobar la configuración desde Ajustes. */
    public function emitirPrueba(): ?WebhookEntrega
    {
        if (! $this->activo()) {
            return null;
        }

        return WebhookEntrega::create([
            'uuid'    => (string) Str::uuid(),
            'evento'  => 'prueba',
            'payload' => [
                'evento'     => 'prueba',
                'ocurrio_en' => now()->toIso8601String(),
                'hotel'      => 'Mi Hostal Hostel',
                'mensaje'    => 'Si ves esto, la firma y la URL están bien configuradas.',
            ],
            'estado'             => WebhookEntrega::PENDIENTE,
            'proximo_intento_at' => now(),
        ]);
    }

    /** Intenta una entrega y actualiza su estado. */
    public function enviar(WebhookEntrega $entrega): bool
    {
        if (! $this->activo()) {
            return false;
        }

        $cuerpo = json_encode($entrega->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $entrega->increment('intentos');

        try {
            $respuesta = Http::timeout(self::TIMEOUT)
                ->withHeaders([
                    'X-Llama-Event'     => $entrega->evento,
                    'X-Llama-Delivery'  => $entrega->uuid,
                    'X-Llama-Signature' => 'sha256='.hash_hmac('sha256', $cuerpo, (string) $this->secreto()),
                ])
                ->withBody($cuerpo, 'application/json')
                ->post($this->url());

            if ($respuesta->successful()) {
                $entrega->update([
                    'estado'             => WebhookEntrega::ENVIADO,
                    'respuesta_http'     => $respuesta->status(),
                    'ultimo_error'       => null,
                    'enviado_at'         => now(),
                    'proximo_intento_at' => null,
                ]);

                return true;
            }

            $this->reprogramar($entrega, "HTTP {$respuesta->status()}", $respuesta->status());
        } catch (\Throwable $e) {
            $this->reprogramar($entrega, $e->getMessage(), null);
        }

        return false;
    }

    private function reprogramar(WebhookEntrega $entrega, string $error, ?int $codigo): void
    {
        $intentos = $entrega->intentos;
        $espera   = WebhookEntrega::ESPERAS[$intentos - 1] ?? null;

        if ($espera === null) {
            $entrega->update([
                'estado'             => WebhookEntrega::FALLIDO,
                'respuesta_http'     => $codigo,
                'ultimo_error'       => $error,
                'proximo_intento_at' => null,
            ]);

            Notificacion::crear('webhook_fallido',
                "Webhook «{$entrega->evento}» no se pudo entregar tras {$intentos} intentos: ".mb_substr($error, 0, 120));

            return;
        }

        $entrega->update([
            'respuesta_http'     => $codigo,
            'ultimo_error'       => $error,
            'proximo_intento_at' => now()->addSeconds($espera),
        ]);
    }
}
