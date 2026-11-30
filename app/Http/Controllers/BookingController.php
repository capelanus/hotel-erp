<?php

namespace App\Http\Controllers;

use App\Enums\EstadoReserva;
use App\Exceptions\CodigoDescuentoNoValido;
use App\Models\Reserva;
use App\Models\Notificacion;
use App\Services\CodigosDescuento;
use App\Services\ReservaCoincidencias;
use App\Services\ReservaLifecycle;
use App\Services\TarifaDiaria;
use App\Services\TarifarioService;
use App\Support\Telefono;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    private const EMPRESA = 1;

    public function __construct(
        private TarifarioService $tarifario,
        private ReservaLifecycle $lifecycle,
        private ReservaCoincidencias $coincidencias,
        private TarifaDiaria $tarifaDiaria,
        private CodigosDescuento $codigos,
    ) {
    }

    /* ═══════════════════════════════════════════════════════════
       Rutas publicas
       ═══════════════════════════════════════════════════════════ */

    public function index(Request $request)
    {
        // Solo los tipos que el hotel tiene realmente en inventario vendible
        $existentes = $this->tarifario->habitacionesVendibles()
            ->groupBy('tipo')
            ->map(fn ($g) => [
                'precio_min' => (float) $g->min('precio_noche'),
                'total'      => $g->count(),
            ]);

        $tipos = [];
        foreach ($this->tarifario->tiposMeta as $key => $meta) {
            if (isset($existentes[$key])) {
                $tipos[$key] = array_merge($meta, $existentes[$key]);
            }
        }

        // Prellenado desde la web principal:  /reservar?fecha=&noches=&pax=
        $hoy    = Carbon::today();
        $manana = $hoy->copy()->addDay()->toDateString();

        $prefFecha = $manana;
        if ($request->filled('fecha')) {
            try {
                $f = Carbon::parse($request->query('fecha'))->startOfDay();
                if ($f->gte($hoy)) {
                    $prefFecha = $f->toDateString();
                }
            } catch (\Throwable $e) {
                // fecha invalida en la URL: se ignora y queda manana
            }
        }

        $prefNoches = max(1, min(30, (int) $request->query('noches', 1)));
        $prefPax    = max(1, min(10, (int) $request->query('pax', 1)));
        $prefAuto   = $request->filled('fecha');

        // Sin promo: en el canal web la tarifa ya es plana desde la primera
        // noche (ver TarifarioService::inventarioPublico).
        return view('booking.index', compact(
            'tipos', 'prefFecha', 'prefNoches', 'prefPax', 'prefAuto'
        ));
    }

    public function disponibilidad(Request $request)
    {
        $request->validate([
            'fecha_llegada' => 'required|date|after_or_equal:today',
            'noches'        => 'required|integer|min:1|max:30',
            'pax'           => 'nullable|integer|min:1|max:10',
        ]);

        $llegada = Carbon::parse($request->fecha_llegada)->startOfDay();
        $salida  = $llegada->copy()->addDays((int) $request->noches);
        $pax     = (int) ($request->pax ?? 1);

        $inv = $this->tarifario->inventarioPublico($llegada, $salida);
        // Habitacion con ventana a la calle: no es un tipo aparte, es una
        // opcion del tipo al que pertenece, asi que viaja dentro de su ficha
        // y no como una clave suelta (el frontend recorre las claves como si
        // todas fueran tipos de habitacion).
        $ventana = $this->tarifario->ventanaCalle($llegada, $salida);

        $resultado = [];
        foreach ($this->tarifario->tiposMeta as $key => $meta) {
            // Tipo que el hotel no tiene en inventario vendible: no se ofrece
            if (! isset($inv[$key]) || $inv[$key]['capacidad'] === 0) {
                continue;
            }

            $libres = $inv[$key]['libres'];
            $cabe   = $pax <= $meta['pax'];

            $base = [
                'label'      => $meta['label'],
                'desc'       => $meta['desc'],
                'pax'        => $meta['pax'],
                'precio_min' => $inv[$key]['precio_min'],
                'precio_primera_noche'       => $inv[$key]['precio_primera_min'] ?? null,
                'precio_primera_noche_promo' => $inv[$key]['precio_primera_promo_min'] ?? null,
            ];

            $base = $this->conTemporada($base, $key, $inv[$key], $llegada, (int) $request->noches);

            if ($libres > 0 && $cabe) {
                $delTipo = $ventana['por_tipo'][$key]['libres'] ?? 0;

                $resultado[$key] = $base + [
                    'disponible'  => true,
                    'disponibles' => $libres,
                    'ventana_calle' => $delTipo > 0 ? [
                        'libres'  => $delTipo,
                        'recargo' => $ventana['recargo'],
                    ] : null,
                ];
            } else {
                $resultado[$key] = $base + [
                    'disponible' => false,
                    'motivo'     => ! $cabe
                        ? 'Hasta ' . $meta['pax'] . ' huésped' . ($meta['pax'] > 1 ? 'es' : '')
                        : 'Sin cupo en esas fechas',
                ];
            }
        }

        return response()->json($resultado);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fecha_llegada'   => 'required|date|after_or_equal:today',
            'noches'          => 'required|integer|min:1|max:30',
            'tipo_habitacion' => 'required|in:' . implode(',', array_keys($this->tarifario->tiposMeta)),
            'num_pax'         => 'required|integer|min:1|max:10',
            'nombre_huesped'  => 'required|string|max:200',
            'telefono_huesped'=> 'required|string|max:30',
            'email_huesped'   => 'nullable|email|max:200',
            'hora_llegada'    => 'nullable|string|max:5',
            'documento_huesped' => 'nullable|string|max:30',
            'notas_huesped'   => 'nullable|string|max:500',
            'codigo_descuento'=> 'nullable|string|max:30',
            'ventana_calle'   => 'nullable|boolean',
        ], [
            'telefono_huesped.required' => 'Necesitamos un teléfono o WhatsApp para confirmar tu reserva.',
        ]);

        $telefono = Telefono::normalizar($data['telefono_huesped']);
        if (! Telefono::esValido($telefono)) {
            return back()->withInput()->withErrors([
                'telefono_huesped' => 'Revisa el teléfono: escríbelo como +51 999 999 999.',
            ]);
        }

        $llegada = Carbon::parse($data['fecha_llegada'])->startOfDay();
        $salida  = $llegada->copy()->addDays((int) $data['noches']);

        // Ultima comprobacion antes de grabar: alguien pudo reservar mientras
        // el huesped llenaba el formulario.
        $inv  = $this->tarifario->inventarioPublico($llegada, $salida);
        $tipo = $data['tipo_habitacion'];

        if (! isset($inv[$tipo]) || $inv[$tipo]['libres'] < 1) {
            return back()
                ->withInput()
                ->withErrors([
                    'tipo_habitacion' => 'Justo se ocupó la última habitación de ese tipo para esas fechas. '
                        . 'Elige otra habitación u otras fechas, o escríbenos por WhatsApp.',
                ]);
        }

        if ((int) $data['num_pax'] > $this->tarifario->tiposMeta[$tipo]['pax']) {
            return back()
                ->withInput()
                ->withErrors([
                    'num_pax' => 'Esa habitación admite hasta ' . $this->tarifario->tiposMeta[$tipo]['pax'] . ' huéspedes.',
                ]);
        }

        $precio  = (float) ($inv[$tipo]['precio_min'] ?? 0);
        // Promo de primera noche (si esta activa): se cobra el precio con
        // descuento, no el de lista. Si no hay promo o el tipo no tiene
        // recargo de primera noche, precio_primera_promo_min viene null y
        // se cae al precio normal de primera noche.
        $primera = $inv[$tipo]['precio_primera_promo_min'] ?? $inv[$tipo]['precio_primera_min'] ?? null;
        $primera = $primera !== null ? (float) $primera : null;
        $token   = strtoupper(Str::random(8));

        // Código de descuento de un solo uso (opcional).
        $codigo = null;
        if (filled($data['codigo_descuento'] ?? null)) {
            try {
                $codigo = $this->codigos->vigente($data['codigo_descuento']);
            } catch (CodigoDescuentoNoValido $e) {
                return back()->withInput()->withErrors(['codigo_descuento' => $e->getMessage()]);
            }
        }
        $totalLista = $this->tarifaDiaria->cotizar($tipo, $llegada, (int) $data['noches'], $precio, $primera)['total'];
        $descuento  = $codigo ? $codigo->descuentoSobre($totalLista) : 0.0;

        // Habitacion con ventana a la calle: se fija la habitacion concreta
        // (si no, dos huespedes podrian pagar por la misma ventana) y el
        // recargo se suma aparte del precio del tipo. Va fuera del descuento:
        // el codigo descuenta el alojamiento, no los extras.
        $habitacionId    = null;
        $recargoVentana  = null;

        if ($request->boolean('ventana_calle')) {
            $habitacionId = $this->tarifario->ventanaAsignable($tipo, $llegada, $salida);

            if ($habitacionId === null) {
                return back()->withInput()->withErrors([
                    'ventana_calle' => 'La habitación con ventana a la calle se ocupó para esas fechas. '
                        . 'Puedes reservar igual sin esa opción, o escribirnos por WhatsApp.',
                ]);
            }

            $recargoVentana = round(
                (float) config('reservas.recargo_ventana_calle') * (int) $data['noches'], 2
            );
        }

        try {
            $reserva = DB::transaction(function () use ($data, $tipo, $telefono, $precio, $primera, $token, $codigo, $totalLista, $descuento, $habitacionId, $recargoVentana) {
                $reserva = Reserva::create([
                    'empresa_id'        => self::EMPRESA,
                    'tipo_habitacion'   => $tipo,
                    'habitacion_id'     => $habitacionId,
                    'nombre_huesped'    => $data['nombre_huesped'],
                    'telefono_huesped'  => $telefono,
                    'email_huesped'     => $data['email_huesped'] ?? null,
                    'num_pax'           => $data['num_pax'],
                    'fecha_reserva'     => now()->toDateString(),
                    'hora_reserva'      => now()->format('H:i'),
                    'fecha_llegada'     => $data['fecha_llegada'],
                    'hora_llegada'      => $data['hora_llegada'] ?? '14:00',
                    // El mismo cobro que se le muestra junto a la hora elegida.
                    'early_checkin_cobro' => \App\Support\EarlyCheckin::cobro($data['hora_llegada'] ?? '14:00'),
                    'noches'            => $data['noches'],
                    'precio_noche'      => $precio,
                    'precio_primera_noche' => $primera,
                    'total'             => round($totalLista - $descuento + (float) $recargoVentana, 2),
                    'recargo_ventana'   => $recargoVentana,
                    'codigo_descuento_id'  => $codigo?->id,
                    'descuento_porcentaje' => $codigo?->porcentaje,
                    'descuento_monto'      => $codigo ? $descuento : null,
                    'adelanto'          => 0,
                    'estado'            => EstadoReserva::Solicitada->value,
                    'fecha_limite_adelanto' => now()->addHours((int) config('reservas.adelanto_limite_horas')),
                    'origen'            => 'web',
                    'token_confirmacion'=> $token,
                    'documento_huesped' => $data['documento_huesped'] ?? null,
                    'notas_huesped'     => $data['notas_huesped'] ?? null,
                ]);
                // Dentro de la transacción: si otro huésped lo usó en el mismo
                // instante, no queda una reserva con un descuento que no le tocaba.
                if ($codigo) {
                    $this->codigos->canjear($codigo, $reserva);
                }

                return $reserva;
            });
        } catch (CodigoDescuentoNoValido $e) {
            return back()->withInput()->withErrors(['codigo_descuento' => $e->getMessage()]);
        }

        $this->lifecycle->registrarCreacion($reserva, null, ['origen' => 'web']);

        // Queda escrito en el seguimiento porque esta reserva llega con una
        // habitacion concreta ya asignada, al contrario que el resto de las
        // reservas web: recepcion tiene que saber que no puede moverla sin
        // devolverle el recargo al huesped.
        if ($recargoVentana) {
            $numero = $reserva->habitacion?->numero;
            $this->lifecycle->seguimiento($reserva, null, 'sistema',
                'Pidió habitación con ventana a la calle' . ($numero ? " ({$numero})" : '')
                . ': + S/ ' . number_format($recargoVentana, 2) . ' por '
                . $data['noches'] . ' noche' . ($data['noches'] > 1 ? 's' : '')
                . '. La habitación queda asignada desde la reserva.');
        }

        if ($codigo) {
            $this->lifecycle->seguimiento($reserva, null, 'sistema',
                "Código de descuento {$codigo->codigo}: {$codigo->porcentajeTexto()} (− S/ " . number_format($descuento, 2)
                . ' sobre S/ ' . number_format($totalLista, 2) . ')');
        }

        // La web no bloquea al huésped por un posible duplicado: crea la
        // reserva y deja aviso para que recepción lo revise.
        $duplicados = $this->coincidencias->duplicados(
            $reserva->documento_huesped, $telefono, $reserva->nombre_huesped, $llegada, (int) $data['noches'], $reserva->id
        );
        if ($duplicados->isNotEmpty()) {
            $ids = $duplicados->pluck('id')->map(fn ($id) => "#{$id}")->implode(', ');
            $this->lifecycle->seguimiento($reserva, null, 'sistema', "Posible duplicado de la(s) reserva(s) {$ids} (mismo huésped, fechas que se cruzan).");
            Notificacion::crear('reserva_duplicada', "Posible reserva duplicada: {$reserva->nombre_huesped} (web) coincide con {$ids}");
        }

        $mensaje = sprintf(
            '%s reservó %s · %d %s desde el %s · S/ %s',
            $data['nombre_huesped'],
            $this->tarifario->tiposMeta[$tipo]['label'] ?? $tipo,
            $data['noches'],
            $data['noches'] == 1 ? 'noche' : 'noches',
            $llegada->locale('es')->isoFormat('D [de] MMM'),
            number_format($reserva->total, 2)
        );
        Notificacion::crear('reserva_web', $mensaje);

        return redirect()->route('booking.confirmacion', $token);
    }

    /**
     * El huésped comprueba su código antes de reservar, para ver el total
     * con descuento. No lo consume: eso pasa al confirmar la reserva.
     */
    public function validarCodigo(Request $request)
    {
        $request->validate(['codigo' => 'required|string|max:30']);

        try {
            $c = $this->codigos->vigente($request->codigo);
        } catch (CodigoDescuentoNoValido $e) {
            return response()->json(['ok' => false, 'mensaje' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok'         => true,
            'codigo'     => $c->codigo,
            'porcentaje' => (float) $c->porcentaje,
            'mensaje'    => 'Código aplicado: ' . $c->porcentajeTexto() . ' de descuento.',
        ]);
    }

    public function confirmacion(string $token)
    {
        $reserva = Reserva::where('token_confirmacion', $token)->firstOrFail();
        $meta    = $this->tarifario->tiposMeta[$reserva->tipo_habitacion] ?? ['label' => $reserva->tipo_habitacion];

        return view('booking.confirmacion', compact('reserva', 'meta'));
    }

    /**
     * Tarifario publico para consumo de la web de marketing
     * (mihostal.example.com). Sin autenticacion: es informacion ya
     * publica hoy via /reservar. Cacheado 60s para no golpear la BD
     * en cada visita.
     */
    /**
     * Disponibilidad publica por rango de fechas, para el cotizador de grupos
     * de mihostal.example.com. Se sirve al navegador por el proxy nginx
     * "location ^~ /api/web/", asi que viaja en el MISMO origen: sin CORS y
     * sin que el navegador vea nada del ERP.
     *
     * Devuelve el minimo de unidades libres en TODAS las noches del rango
     * (eso ya lo resuelve TarifarioService::inventario), nunca la suma.
     * No expone numeros de habitacion, nombres ni datos internos.
     */
    public function apiDisponibilidad(Request $request)
    {
        $data = $request->validate([
            'checkin'  => 'required|date_format:Y-m-d|after_or_equal:today',
            'checkout' => 'required|date_format:Y-m-d|after:checkin',
        ]);

        $llegada = Carbon::parse($data['checkin'])->startOfDay();
        $salida  = Carbon::parse($data['checkout'])->startOfDay();
        $noches  = (int) $llegada->diffInDays($salida);

        if ($noches < 1 || $noches > 60) {
            return response()->json(['error' => 'rango_invalido'], 422);
        }

        $clave = 'disp_web_' . $llegada->toDateString() . '_' . $salida->toDateString();

        $payload = Cache::remember($clave, 300, function () use ($llegada, $salida, $noches) {
            $inv   = $this->tarifario->inventarioPublico($llegada, $salida);
            $tipos = [];

            foreach ($this->tarifario->tiposMeta as $key => $meta) {
                if (! isset($inv[$key]) || $inv[$key]['capacidad'] === 0) {
                    continue;
                }
                $tipos[] = [
                    'tipo'                  => $key,
                    'label'                 => $meta['label'],
                    'pax'                   => $meta['pax'],
                    'capacidad'             => (int) $inv[$key]['capacidad'],
                    'unidades_libres'       => (int) $inv[$key]['libres'],
                    'tarifa_noche'          => $inv[$key]['precio_min'],
                    'tarifa_primera_noche'  => $inv[$key]['precio_primera_min'],
                ];
                $tipos[array_key_last($tipos)] = $this->conTemporadaApi(end($tipos), $key, $inv[$key], $llegada, $noches);
            }

            return [
                'checkin'        => $llegada->toDateString(),
                'checkout'       => $salida->toDateString(),
                'noches'         => $noches,
                'disponibilidad' => $tipos,
                'generado'       => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            ];
        });

        return response()->json($payload)
            ->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * Lead de grupo desde el calculador de mihostal.example.com/grupos/.
     * Llega por el proxy "location ^~ /api/web/", asi que el navegador lo ve
     * como mismo origen. Sin CSRF (esta excluido en bootstrap/app.php) porque
     * el origen real es otro dominio; a cambio lleva throttle y honeypot.
     */
    public function apiLeadGrupo(Request $request)
    {
        $data = $request->validate([
            'cotizacion_id'  => 'required|string|max:20',
            'nombre'         => 'required|string|max:150',
            'organizacion'   => 'nullable|string|max:150',
            'email'          => 'required|email|max:150',
            'whatsapp'       => 'nullable|string|max:30',
            'tipo_grupo'     => 'nullable|string|max:60',
            'comentarios'    => 'nullable|string|max:2000',
            'consentimiento' => 'accepted',
            'resumen'        => 'nullable|string|max:4000',
        ], [
            'consentimiento.accepted' => 'Hace falta aceptar el tratamiento de tus datos para poder responderte.',
        ]);

        $lead = \App\Models\LeadGrupo::create([
            'cotizacion_id'  => $data['cotizacion_id'],
            'nombre'         => $data['nombre'],
            'organizacion'   => $data['organizacion'] ?? null,
            'email'          => $data['email'],
            'whatsapp'       => $data['whatsapp'] ?? null,
            'tipo_grupo'     => $data['tipo_grupo'] ?? null,
            'comentarios'    => $data['comentarios'] ?? null,
            'resumen'        => $data['resumen'] ?? null,
            'consentimiento' => true,
            'ip'             => $request->ip(),
        ]);

        return response()->json(['ok' => true, 'cotizacion_id' => $lead->cotizacion_id], 201);
    }

    public function apiTarifario()
    {
        $cache = Cache::remember('tarifario_web', 60, fn () => [
            'generado_en' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'tipos'       => $this->tarifario->paraWeb(),
        ]);

        return response()->json($cache)->header('Cache-Control', 'public, max-age=60');
    }

    /* ── Temporadas (precio por día) ─────────────────────────────── */

    /**
     * Ajusta lo que ve el huésped en /reservar cuando la estadía toca alguna
     * noche con precio de temporada (ver App\Services\TarifaDiaria).
     *
     * La página calcula el total en el navegador como
     * (precio_primera_noche ?? precio_min) + precio_min × (noches − 1). Con
     * temporada se manda el promedio por noche como precio_min y la primera
     * noche en null: esa misma fórmula da el total exacto, que es el que se
     * graba al reservar. Sin temporada la respuesta queda igual que antes.
     */
    private function conTemporada(array $base, string $tipo, array $datosInv, Carbon $llegada, int $noches): array
    {
        $cot = $this->cotizacionWeb($tipo, $datosInv, $llegada, $noches);
        $base['total_estadia'] = $cot['total'];

        if (! $cot['con_temporada']) {
            return $base;
        }

        return array_merge($base, [
            'precio_min'                 => $cot['total'] / max(1, $noches),
            'precio_primera_noche'       => null,
            'precio_primera_noche_promo' => null,
            'tarifa_temporada'           => true,
        ]);
    }

    /** Lo mismo para la API pública que usa el calculador de la web de marketing. */
    private function conTemporadaApi(array $fila, string $tipo, array $datosInv, Carbon $llegada, int $noches): array
    {
        $cot = $this->cotizacionWeb($tipo, $datosInv, $llegada, $noches);
        $fila['total_estadia'] = $cot['total'];

        if ($cot['con_temporada']) {
            $fila['tarifa_noche']         = $cot['total'] / max(1, $noches);
            $fila['tarifa_primera_noche'] = null;
            $fila['tarifa_temporada']     = true;
        }

        return $fila;
    }

    /** Misma base que usa store() para grabar: precio por noche y primera noche (con promo si la hay). */
    private function cotizacionWeb(string $tipo, array $datosInv, Carbon $llegada, int $noches): array
    {
        $precio  = (float) ($datosInv['precio_min'] ?? 0);
        $primera = $datosInv['precio_primera_promo_min'] ?? $datosInv['precio_primera_min'] ?? null;

        return $this->tarifaDiaria->cotizar($tipo, $llegada, $noches, $precio, $primera !== null ? (float) $primera : null);
    }
}
