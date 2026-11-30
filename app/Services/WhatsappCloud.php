<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\MensajeWhatsapp;
use App\Support\Telefono;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Envío de WhatsApp por la Cloud API oficial de Meta.
 *
 * Fuera de una conversación abierta por el contacto, Meta solo deja mandar
 * PLANTILLAS aprobadas en WhatsApp Manager, así que todo aviso se manda como
 * plantilla con sus parámetros. La API no escribe en grupos: se manda a cada
 * número de la lista.
 *
 * Los mensajes van a una cola (whatsapp_mensajes): se intentan enviar al
 * momento y el scheduler reintenta los que fallaron, con espera creciente.
 */
class WhatsappCloud
{
    public const VERSION_API = 'v22.0';
    private const TIMEOUT = 8;
    private const MAX_INTENTOS = 6;
    /** Minutos de espera antes de cada reintento. */
    private const ESPERAS = [1, 5, 15, 60, 180];

    public function activo(): bool
    {
        return (bool) Ajuste::get('whatsapp_activo')
            && $this->token() !== null
            && (bool) Ajuste::get('whatsapp_phone_number_id');
    }

    public function token(): ?string
    {
        $cifrado = Ajuste::get('whatsapp_token');
        if (! $cifrado) {
            return null;
        }
        try {
            return Crypt::decryptString($cifrado);
        } catch (\Throwable) {
            return null;
        }
    }

    public function guardarToken(string $token, ?string $por = null): void
    {
        Ajuste::set('whatsapp_token', Crypt::encryptString(trim($token)), $por);
    }

    /** Números de limpieza en el formato que pide Meta: solo dígitos con código de país. */
    public function destinosLimpieza(): Collection
    {
        return collect(preg_split('/[,;\n]+/', (string) Ajuste::get('whatsapp_destinos_limpieza')))
            ->map(fn ($n) => self::formatoMeta($n))
            ->filter()
            ->unique()
            ->values();
    }

    public static function formatoMeta(?string $numero): ?string
    {
        $e164 = Telefono::normalizar($numero);

        return $e164 ? ltrim($e164, '+') : null;
    }

    /** Pone un mensaje de plantilla en la cola. */
    public function encolar(string $evento, string $destino, string $plantilla, array $parametros, array $contexto = []): MensajeWhatsapp
    {
        return MensajeWhatsapp::create([
            'evento'             => $evento,
            'destino'            => $destino,
            'plantilla'          => $plantilla,
            'idioma'             => (string) (Ajuste::get('whatsapp_idioma') ?: 'es'),
            'parametros'         => array_values(array_map(fn ($p) => self::textoParametro($p), $parametros)),
            'habitacion_id'      => $contexto['habitacion_id'] ?? null,
            'estancia_id'        => $contexto['estancia_id'] ?? null,
            'estado'             => MensajeWhatsapp::PENDIENTE,
            'proximo_intento_at' => now(),
        ]);
    }

    /** Intenta enviar un mensaje y deja registrado el resultado. */
    public function enviar(MensajeWhatsapp $m): bool
    {
        if (! $this->activo() || $m->estado === MensajeWhatsapp::ENVIADO) {
            return false;
        }

        $m->increment('intentos');

        $cuerpo = [
            'messaging_product' => 'whatsapp',
            'to'                => $m->destino,
            'type'              => 'template',
            'template'          => array_filter([
                'name'       => $m->plantilla,
                'language'   => ['code' => $m->idioma],
                'components' => $m->parametros ? [[
                    'type'       => 'body',
                    'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => $t], $m->parametros),
                ]] : null,
            ]),
        ];

        try {
            $r = Http::timeout(self::TIMEOUT)
                ->withToken($this->token())
                ->acceptJson()
                ->post($this->url(), $cuerpo);

            $wamid = $r->json('messages.0.id');
            if ($r->successful() && $wamid) {
                $m->update([
                    'estado'             => MensajeWhatsapp::ENVIADO,
                    'wamid'              => $wamid,
                    'enviado_at'         => now(),
                    'ultimo_error'       => null,
                    'proximo_intento_at' => null,
                ]);

                return true;
            }

            $error = 'HTTP ' . $r->status() . ': ' . ($r->json('error.message') ?? mb_substr($r->body(), 0, 300));
            // Errores de configuración (token, plantilla, número) no se arreglan reintentando.
            $definitivo = in_array($r->status(), [400, 401, 403, 404], true);
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 300);
            $definitivo = false;
        }

        $agotado = $definitivo || $m->intentos >= self::MAX_INTENTOS;
        $m->update([
            'estado'             => $agotado ? MensajeWhatsapp::FALLIDO : MensajeWhatsapp::PENDIENTE,
            'ultimo_error'       => $error,
            'proximo_intento_at' => $agotado ? null : now()->addMinutes(self::ESPERAS[min($m->intentos - 1, count(self::ESPERAS) - 1)]),
        ]);

        return false;
    }

    /** Envía lo pendiente cuya hora de intento ya llegó. */
    public function procesarCola(int $limite = 25): array
    {
        $ok = 0; $fallos = 0;
        MensajeWhatsapp::where('estado', MensajeWhatsapp::PENDIENTE)
            ->where('proximo_intento_at', '<=', now())
            ->orderBy('id')
            ->limit($limite)
            ->get()
            ->each(function ($m) use (&$ok, &$fallos) {
                $this->enviar($m) ? $ok++ : $fallos++;
            });

        return ['enviados' => $ok, 'fallidos' => $fallos];
    }

    private function url(): string
    {
        return 'https://graph.facebook.com/' . self::VERSION_API . '/' . Ajuste::get('whatsapp_phone_number_id') . '/messages';
    }

    /** Meta rechaza parámetros vacíos, con saltos de línea o con más de 4 espacios seguidos. */
    private static function textoParametro($valor): string
    {
        $t = trim(preg_replace('/\s+/', ' ', (string) $valor));

        return $t === '' ? '—' : mb_substr($t, 0, 200);
    }
}
