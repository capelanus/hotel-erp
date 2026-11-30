<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Historial;
use App\Models\WebhookEntrega;
use App\Services\Webhooks;
use App\Services\WhatsappCloud;
use App\Services\AvisosLimpieza;
use App\Models\MensajeWhatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AjusteController extends Controller
{
    public function index(Webhooks $webhooks, WhatsappCloud $wa)
    {
        return view('ajustes.index', [
            'campos'   => Ajuste::CAMPOS,
            'valores'  => Ajuste::todos(),
            'defaults' => [
                'no_show_horas'         => config('reservas.no_show_horas'),
                'adelanto_limite_horas' => config('reservas.adelanto_limite_horas'),
            ],
            'webhookActivo'  => $webhooks->activo(),
            'webhookSecreto' => $webhooks->secreto(),
            'eventos'        => Webhooks::EVENTOS,
            'entregas'       => WebhookEntrega::latest('id')->limit(10)->get(),
            'tokens'         => Auth::user()->tokens()->latest('id')->get(),
            'tokenNuevo'     => session('token_nuevo'),
            'wa' => [
                'activo'      => $wa->activo(),
                'encendido'   => (bool) Ajuste::get('whatsapp_activo'),
                'tieneToken'  => $wa->token() !== null,
                'phoneId'     => Ajuste::get('whatsapp_phone_number_id'),
                'plantilla'   => Ajuste::get('whatsapp_plantilla_limpieza') ?: AvisosLimpieza::PLANTILLA_DEFECTO,
                'idioma'      => Ajuste::get('whatsapp_idioma') ?: 'es',
                'destinos'    => Ajuste::get('whatsapp_destinos_limpieza'),
                'mensajes'    => MensajeWhatsapp::with('habitacion')->latest('id')->limit(10)->get(),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'yape_numero'           => 'nullable|string|max:40',
            'yape_titular'          => 'nullable|string|max:100',
            'banco_nombre'          => 'nullable|string|max:60',
            'banco_cuenta'          => 'nullable|string|max:40',
            'banco_cci'             => 'nullable|string|max:40',
            'banco_titular'         => 'nullable|string|max:100',
            'no_show_horas'         => 'nullable|integer|min:0|max:72',
            'adelanto_limite_horas' => 'nullable|integer|min:1|max:720',
            'webhook_url'           => 'nullable|url|max:500',
            // Ojo: todo campo de Ajuste::CAMPOS tiene que estar aquí. El bucle
            // de abajo recorre CAMPOS y guarda null si la clave no llegó
            // validada, así que olvidar uno lo borra en cada guardado.
            'hotel_direccion'       => 'nullable|string|max:200',
            'hotel_referencia'      => 'nullable|string|max:200',
            'hotel_telefono'        => 'nullable|string|max:40',
            'hotel_maps_url'        => 'nullable|url|max:500',
            'hotel_waze_url'        => 'nullable|url|max:500',
            'hotel_checkin'         => 'nullable|date_format:H:i',
            'hotel_checkout'        => 'nullable|date_format:H:i',
        ]);

        $usuario = Auth::user()?->nombre;
        foreach (array_keys(Ajuste::CAMPOS) as $clave) {
            Ajuste::set($clave, $data[$clave] ?? null, $usuario);
        }

        Historial::log('ajustes_editados', 'Ajustes del hotel actualizados');

        return redirect()->route('ajustes.index')->with('success', 'Ajustes guardados.');
    }

    /* ── Webhooks para n8n ──────────────────────────────────────── */

    public function regenerarSecretoWebhook(Webhooks $webhooks)
    {
        $webhooks->regenerarSecreto(Auth::user()?->nombre);
        Historial::log('ajustes_editados', 'Secreto del webhook regenerado');

        return redirect()->route('ajustes.index')
            ->with('success', 'Secreto regenerado: cópialo en n8n, el anterior ya no valida las firmas.');
    }

    public function probarWebhook(Webhooks $webhooks)
    {
        if (! $webhooks->activo()) {
            return back()->with('error', 'Configura primero la URL y genera el secreto.');
        }

        $entrega = $webhooks->emitirPrueba();
        $enviado = $entrega && $webhooks->enviar($entrega);
        $entrega?->refresh();

        return redirect()->route('ajustes.index')->with(
            $enviado ? 'success' : 'error',
            $enviado
                ? 'Evento de prueba entregado correctamente (HTTP '.$entrega->respuesta_http.').'
                : 'No se pudo entregar la prueba: '.($entrega?->ultimo_error ?? 'sin respuesta').'. Queda en la cola para reintentar.'
        );
    }

    /* ── WhatsApp (Cloud API de Meta) ───────────────────────────── */

    public function guardarWhatsapp(Request $request, WhatsappCloud $wa)
    {
        $data = $request->validate([
            'whatsapp_activo'            => 'nullable|boolean',
            'whatsapp_token'             => 'nullable|string|min:20|max:1000',
            'whatsapp_phone_number_id'   => 'nullable|digits_between:6,30',
            'whatsapp_plantilla_limpieza'=> ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'whatsapp_idioma'            => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2}(_[A-Z]{2})?$/'],
            'whatsapp_destinos_limpieza' => 'nullable|string|max:500',
        ], [
            'whatsapp_plantilla_limpieza.regex' => 'El nombre de la plantilla va en minúsculas, números y guiones bajos, como en WhatsApp Manager.',
            'whatsapp_idioma.regex'             => 'El idioma va como en WhatsApp Manager: es, es_PE, es_MX…',
            'whatsapp_phone_number_id.digits_between' => 'El identificador del número son solo dígitos (WhatsApp Manager → Configuración de la API).',
        ]);

        // Cada número tiene que poder convertirse a formato internacional.
        $malos = collect(preg_split('/[,;\n]+/', (string) ($data['whatsapp_destinos_limpieza'] ?? '')))
            ->map('trim')->filter()
            ->reject(fn ($n) => WhatsappCloud::formatoMeta($n) !== null);
        if ($malos->isNotEmpty()) {
            return back()->withInput()->withErrors(['whatsapp_destinos_limpieza' => 'Revisa estos números: ' . $malos->implode(', ') . '. Escríbelos como +51 987 654 321.']);
        }

        $por = Auth::user()?->nombre;
        Ajuste::set('whatsapp_activo', $request->boolean('whatsapp_activo') ? '1' : '', $por);
        Ajuste::set('whatsapp_phone_number_id', $data['whatsapp_phone_number_id'] ?? null, $por);
        Ajuste::set('whatsapp_plantilla_limpieza', $data['whatsapp_plantilla_limpieza'] ?? null, $por);
        Ajuste::set('whatsapp_idioma', $data['whatsapp_idioma'] ?? null, $por);
        Ajuste::set('whatsapp_destinos_limpieza', $data['whatsapp_destinos_limpieza'] ?? null, $por);
        // El token solo se reemplaza si escriben uno nuevo (no se muestra nunca).
        if (filled($data['whatsapp_token'] ?? null)) {
            $wa->guardarToken($data['whatsapp_token'], $por);
        }

        Historial::log('ajustes_editados', 'Configuración de WhatsApp actualizada' . ($request->boolean('whatsapp_activo') ? ' (activo)' : ' (apagado)'));

        return redirect()->route('ajustes.index')->with('success', 'Configuración de WhatsApp guardada.');
    }

    /** Manda la plantilla de limpieza con datos de prueba a los números configurados. */
    public function probarWhatsapp(WhatsappCloud $wa)
    {
        if (! $wa->activo()) {
            return back()->with('error', 'Activa WhatsApp y completa el token y el identificador del número.');
        }
        $destinos = $wa->destinosLimpieza();
        if ($destinos->isEmpty()) {
            return back()->with('error', 'Agrega al menos un número de limpieza.');
        }

        $plantilla = Ajuste::get('whatsapp_plantilla_limpieza') ?: AvisosLimpieza::PLANTILLA_DEFECTO;
        $resultados = $destinos->map(function ($d) use ($wa, $plantilla) {
            $m = $wa->encolar('prueba', $d, $plantilla, ['000', now('America/Lima')->format('H:i'), 'prueba del sistema', 'Mensaje de prueba']);
            $ok = $wa->enviar($m);
            $m->refresh();

            return '+' . $d . ': ' . ($ok ? 'enviado' : 'error — ' . $m->ultimo_error);
        });

        $todoOk = $resultados->every(fn ($r) => str_contains($r, ': enviado'));

        return redirect()->route('ajustes.index')->with($todoOk ? 'success' : 'error', 'Prueba de WhatsApp · ' . $resultados->implode(' · '));
    }

    /* ── Tokens de API ──────────────────────────────────────────── */

    public function crearToken(Request $request)
    {
        $data = $request->validate(['nombre' => 'required|string|max:60']);

        $token = Auth::user()->createToken($data['nombre']);
        Historial::log('ajustes_editados', "Token de API creado: {$data['nombre']}");

        // Se muestra una sola vez: Sanctum solo guarda el hash.
        return redirect()->route('ajustes.index')->with('token_nuevo', $token->plainTextToken);
    }

    public function revocarToken(Request $request, int $token)
    {
        $borrados = Auth::user()->tokens()->where('id', $token)->delete();

        if ($borrados) {
            Historial::log('ajustes_editados', "Token de API revocado (#{$token})");
        }

        return redirect()->route('ajustes.index')->with('success', 'Token revocado.');
    }
}
