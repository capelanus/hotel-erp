<?php

namespace App\Http\Controllers;

use App\Enums\EstadoReserva;
use App\Exceptions\SinDisponibilidadException;
use App\Exceptions\TransicionInvalidaException;
use App\Models\Reserva;
use App\Models\Habitacion;
use App\Models\Cliente;
use App\Models\Estancia;
use App\Models\Pago;
use App\Models\Historial;
use App\Models\Ajuste;
use App\Services\ReservaCoincidencias;
use App\Services\ReservaLifecycle;
use App\Services\ReservaMensajes;
use App\Services\ReservaSeguimientoService;
use App\Services\TarifarioService;
use App\Services\VoucherReserva;
use App\Support\CodigoReserva;
use App\Support\Nacionalidades;
use App\Support\Telefono;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class ReservaController extends Controller
{
    private const EMPRESA = 1;

    /** Pestañas de /reservas. El orden importa: es el de la barra. */
    private const TABS = [
        'activas'      => 'Activas',
        'hoy'          => 'Hoy',
        'sin_adelanto' => 'Sin adelanto',
        'por_cerrar'   => 'Por cerrar',
        'historial'    => 'Historial',
    ];

    public function __construct(
        private ReservaLifecycle $lifecycle,
        private ReservaCoincidencias $coincidencias,
        private TarifarioService $tarifario,
        private ReservaSeguimientoService $seguimiento,
    ) {
    }

    public function index(Request $request)
    {
        $tab    = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'activas';
        $busca  = trim((string) $request->query('q', ''));
        $desde  = $request->query('desde');
        $hasta  = $request->query('hasta');
        $origen = $request->query('origen', 'todas');

        $ordenes = ['llegada', 'llegada_lejana', 'recientes'];
        $orden   = in_array($request->query('orden'), $ordenes, true)
            ? $request->query('orden')
            : ($tab === 'historial' ? 'recientes' : 'llegada');

        $query = match ($tab) {
            'hoy'          => $this->seguimiento->llegadasHoyQuery(),
            'sin_adelanto' => $this->seguimiento->sinAdelantoQuery(),
            'por_cerrar'   => $this->seguimiento->porCerrarQuery(),
            'historial'    => $this->seguimiento->historialQuery(),
            default        => $this->seguimiento->activasQuery(),
        };

        if ($desde) {
            $query->whereDate('fecha_llegada', '>=', $desde);
        }
        if ($hasta) {
            $query->whereDate('fecha_llegada', '<=', $hasta);
        }

        if ($origen === 'web') {
            $query->where('origen', 'web');
        } elseif ($origen === 'recepcion') {
            $query->where(fn ($q) => $q->where('origen', '!=', 'web')->orWhereNull('origen'));
        } elseif ($origen !== 'todas' && array_key_exists($origen, config('reservas.origenes'))) {
            $query->where('origen', $origen);
        } else {
            $origen = 'todas';
        }

        $this->seguimiento->aplicarBusqueda($query, $busca);

        match ($orden) {
            'llegada_lejana' => $query->orderBy('fecha_llegada', 'desc')->orderBy('hora_llegada', 'desc'),
            'recientes'      => $query->orderBy('created_at', 'desc'),
            default          => $query->orderBy('fecha_llegada', 'asc')->orderBy('hora_llegada', 'asc'),
        };

        $reservas = $query->paginate(30)->withQueryString();

        return view('reservas.index', [
            'reservas'    => $reservas,
            'tab'         => $tab,
            'tabs'        => self::TABS,
            'contadores'  => $this->seguimiento->contadores(),
            'orden'       => $orden,
            'desde'       => $desde,
            'hasta'       => $hasta,
            'origen'      => $origen,
            'origenes'    => config('reservas.origenes'),
            'busca'       => $busca,
            'hayFiltros'  => $busca !== '' || $desde || $hasta || $origen !== 'todas',
        ]);
    }

    public function create()
    {
        return view('reservas.create', [
            'tiposHabitacion' => $this->tiposVendibles(),
            'origenes'        => config('reservas.origenes'),
            'fechaMin'        => today()->addDays((int) config('reservas.llegada_min_dias'))->toDateString(),
            'fechaMax'        => today()->addDays((int) config('reservas.llegada_max_dias'))->toDateString(),
            'limiteHoras'     => Ajuste::horasLimiteAdelanto(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre_huesped'    => 'required|string|max:255',
            'telefono_huesped'  => 'required|string|max:30',
            'email_huesped'     => 'nullable|email|max:255',
            'documento_huesped' => 'nullable|string|max:30',
            'nacionalidad_huesped' => ['nullable', Rule::in(Nacionalidades::LISTA)],
            'num_pax'           => 'required|integer|min:1|max:20',
            'tipo_habitacion'   => ['required', Rule::in(array_keys($this->tarifario->tiposMeta))],
            'origen'            => ['required', Rule::in(array_keys(config('reservas.origenes')))],
            'fecha_llegada'     => 'required|date',
            'hora_llegada'      => 'required|date_format:H:i',
            'noches'            => 'required|integer|min:1|max:365',
            'precio_noche'      => 'required|numeric|min:0',
            'precio_primera_noche' => 'nullable|numeric|min:0',
            'total'             => 'required|numeric|min:0',
            'adelanto'          => 'nullable|numeric|min:0',
            'metodo_adelanto'   => 'nullable|in:yape,plin,transferencia,efectivo',
            'fecha_limite_adelanto' => 'nullable|date',
            'notas_huesped'     => 'nullable|string|max:1000',
            'confirmar_fecha'   => 'nullable|boolean',
            'confirmar_duplicado' => 'nullable|boolean',
        ], [
            'telefono_huesped.required' => 'El teléfono / WhatsApp es obligatorio.',
            'tipo_habitacion.required'  => 'Elige el tipo de habitación.',
            'tipo_habitacion.in'        => 'Elige un tipo de habitación válido.',
            'origen.required'           => 'Indica por dónde llegó la reserva (origen).',
        ]);

        $telefono = Telefono::normalizar($data['telefono_huesped']);
        if (! Telefono::esValido($telefono)) {
            return back()->withInput()->withErrors(['telefono_huesped' => 'Teléfono inválido. Escríbelo como +51 999 888 777.']);
        }

        $adelanto = (float) ($data['adelanto'] ?? 0);
        if ($adelanto > 0 && empty($data['metodo_adelanto'])) {
            return back()->withInput()->withErrors(['metodo_adelanto' => 'Indica el método del adelanto.']);
        }

        $llegada = Carbon::parse($data['fecha_llegada'])->startOfDay();
        $noches  = (int) $data['noches'];

        if ($fueraDeRango = $this->fechaFueraDeRango($llegada)) {
            if (! $request->boolean('confirmar_fecha')) {
                return back()->withInput()
                    ->withErrors(['fecha_llegada' => $fueraDeRango])
                    ->with('confirmar_fecha_requerida', true);
            }
        }

        $duplicados = $this->coincidencias->duplicados(
            $data['documento_huesped'] ?? null, $telefono, $data['nombre_huesped'], $llegada, $noches
        );
        if ($duplicados->isNotEmpty() && ! $request->boolean('confirmar_duplicado')) {
            return back()->withInput()
                ->withErrors(['duplicado' => 'Este huésped ya tiene una reserva activa en fechas que se cruzan.'])
                ->with('duplicados', $duplicados->map(fn ($r) => [
                    'id' => $r->id, 'nombre' => $r->nombre_huesped, 'llegada' => $r->fecha_llegada->format('d/m/Y'),
                    'noches' => $r->noches, 'estado' => $r->estadoEnum()->label(), 'url' => route('reservas.show', $r),
                ])->all())
                ->with('confirmar_duplicado_requerido', true);
        }

        // Anti-overbooking: sin cupo solo pasa con motivo y permiso de admin.
        $salida = $llegada->copy()->addDays($noches);
        $libres = $this->tarifario->inventario($llegada, $salida)[$data['tipo_habitacion']]['libres'] ?? 0;
        $forzado = null;
        if ($libres < 1) {
            if (! $this->puedeForzarDisponibilidad()) {
                return back()->withInput()->withErrors([
                    'tipo_habitacion' => 'No quedan habitaciones de ese tipo libres en esas fechas. '
                        . 'Elige otro tipo u otras fechas, o pide a un administrador que la registre igual.',
                ]);
            }
            if (! $request->filled('override_motivo')) {
                return back()->withInput()
                    ->withErrors(['override_motivo' => 'No queda cupo de ese tipo en esas fechas. Explica por qué se registra igual.'])
                    ->with('confirmar_overbooking_requerido', true);
            }
            $forzado = trim((string) $request->input('override_motivo'));
        }

        $precioNoche = (float) $data['precio_noche'];
        $total       = (float) $data['total'] ?: ($noches * $precioNoche);
        $limite      = ! empty($data['fecha_limite_adelanto'])
            ? Carbon::parse($data['fecha_limite_adelanto'])
            : now()->addHours(Ajuste::horasLimiteAdelanto());

        $reserva = DB::transaction(function () use ($data, $telefono, $llegada, $noches, $precioNoche, $total, $adelanto, $limite, $request, $forzado) {
            $reserva = Reserva::create([
                'empresa_id'          => self::EMPRESA,
                'tipo_habitacion'     => $data['tipo_habitacion'],
                'atendido_por_id'     => Auth::id(),
                'nombre_huesped'      => trim($data['nombre_huesped']),
                'telefono_huesped'    => $telefono,
                'email_huesped'       => $data['email_huesped'] ?? null,
                'documento_huesped'   => $this->limpiarDocumento($data['documento_huesped'] ?? null),
                'nacionalidad_huesped' => $data['nacionalidad_huesped'] ?? null,
                'num_pax'             => $data['num_pax'],
                'fecha_reserva'       => today(),
                'hora_reserva'        => now()->format('H:i:s'),
                'fecha_llegada'       => $llegada->toDateString(),
                'hora_llegada'        => $data['hora_llegada'] . ':00',
                'noches'              => $noches,
                'precio_noche'        => $precioNoche,
                'precio_primera_noche' => isset($data['precio_primera_noche']) && $data['precio_primera_noche'] !== '' ? (float) $data['precio_primera_noche'] : null,
                'total'               => $total,
                'adelanto'            => 0,
                'metodo_adelanto'     => $data['metodo_adelanto'] ?? null,
                'early_checkin_cobro' => $this->earlyCheckinCobro($data['hora_llegada']),
                'notas_huesped'       => $data['notas_huesped'] ?? null,
                'estado'              => EstadoReserva::Solicitada->value,
                'origen'              => $data['origen'],
                'fecha_limite_adelanto' => $adelanto > 0 ? null : $limite,
            ]);

            $this->lifecycle->registrarCreacion($reserva, Auth::user(), array_filter([
                'origen'          => $data['origen'],
                'fecha_confirmada' => $request->boolean('confirmar_fecha'),
                'duplicado_confirmado' => $request->boolean('confirmar_duplicado'),
                'sobreventa_motivo' => $forzado,
            ]));
            Historial::log('reserva_creada', 'Reserva ' . $reserva->nombre_huesped . ' — ' . $reserva->fecha_llegada->format('d/m/Y'), 'Reserva', $reserva->id);

            if ($forzado !== null) {
                $this->lifecycle->seguimiento($reserva, Auth::user(), 'sistema',
                    'Registrada SIN cupo disponible por ' . (Auth::user()?->nombre ?? 'un administrador') . ': ' . $forzado);
                Historial::log('reserva_sobreventa', "Reserva #{$reserva->id} creada sin cupo: {$forzado}", 'Reserva', $reserva->id);
            }

            if ($adelanto > 0) {
                $metodo = ['yape' => 'yape_plin', 'plin' => 'yape_plin'][$data['metodo_adelanto']] ?? $data['metodo_adelanto'];
                $this->lifecycle->agregarAbono($reserva, $adelanto, $metodo, 'Abono inicial', Auth::user());
            }

            return $reserva;
        });

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva creada correctamente.');
    }

    public function show(Reserva $reserva, ReservaMensajes $mensajes)
    {
        $reserva->load(['habitacion', 'atendidoPor', 'abonos.usuario', 'estancia.habitacion', 'transiciones.usuario', 'seguimientos.usuario']);
        $habitacionesDisponibles = Habitacion::where('estado', 'disponible')
            ->orderBy('orden')->orderBy('numero')->get();

        return view('reservas.show', [
            'reserva'                 => $reserva,
            'habitacionesDisponibles' => $habitacionesDisponibles,
            'habitacionesAsignables'  => Habitacion::where('empresa_id', self::EMPRESA)
                ->whereNotIn('estado', ['no_disponible'])
                ->orderBy('orden')->orderBy('numero')->get(),
            'tiposHabitacion'         => $this->tiposVendibles(),
            'origenes'                => config('reservas.origenes'),
            'canales'                 => array_diff_key(config('reservas.canales_seguimiento'), ['sistema' => 1]),
            'fechaMin'                => today()->addDays((int) config('reservas.llegada_min_dias'))->toDateString(),
            'fechaMax'                => today()->addDays((int) config('reservas.llegada_max_dias'))->toDateString(),
            'plantillas'              => $mensajes->plantillas($reserva),
            'tieneWhatsapp'           => Telefono::esValido(Telefono::normalizar($reserva->telefono_huesped)),
            'nacionalidades'          => Nacionalidades::LISTA,
            // Lo que ya sabemos del huésped por visitas anteriores: evita
            // volver a preguntarle la nacionalidad en el check-in.
            'nacionalidadSugerida'    => $reserva->nacionalidad_huesped
                ?: Nacionalidades::normalizar($this->clienteConocido($reserva)?->nacionalidad)
                ?: (preg_match('/^\d{8}$/', (string) $reserva->documento_huesped) ? 'Peruana' : null),
        ]);
    }

    /**
     * Abre WhatsApp con la plantilla elegida y deja constancia en la
     * bitácora. El formulario va con target="_blank": la pestaña nueva
     * termina en wa.me y el ERP se queda donde estaba.
     */
    public function whatsapp(Reserva $reserva, string $plantilla, ReservaMensajes $mensajes)
    {
        $texto = $mensajes->texto($reserva, $plantilla);
        if ($texto === null) {
            abort(404);
        }

        $url = $this->seguimiento->whatsappUrl($reserva, $texto);
        if (! $url) {
            return back()->with('error', 'Esta reserva no tiene un teléfono válido para WhatsApp.');
        }

        $this->lifecycle->seguimiento($reserva, Auth::user(), 'whatsapp', 'Enviado: ' . $mensajes->label($plantilla));

        // Recordatorio o "¿sigue en pie?" cuentan como contacto hecho.
        if (in_array($plantilla, ['recordatorio', 'sigue_en_pie'], true)
            && $reserva->estadoEnum()->puedeIrA(EstadoReserva::Recordada)) {
            $this->lifecycle->transicionar($reserva, EstadoReserva::Recordada, Auth::user(), $mensajes->label($plantilla) . ' por WhatsApp');
        }

        return redirect()->away($url);
    }

    /** Asigna (o libera) la habitación de una reserva desde su detalle. */
    public function asignarHabitacion(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'habitacion_id' => 'nullable|integer|exists:habitaciones,id',
        ]);

        if (! $reserva->esActiva()) {
            return back()->with('error', 'Solo se puede cambiar la habitación de una reserva activa.');
        }

        if (empty($data['habitacion_id'])) {
            $reserva->update(['habitacion_id' => null]);
            $this->lifecycle->seguimiento($reserva, Auth::user(), 'sistema', 'Habitación liberada (queda sin asignar).');
            return back()->with('success', 'La reserva quedó sin habitación asignada.');
        }

        $habitacion = Habitacion::findOrFail($data['habitacion_id']);
        if ($choque = $this->choqueDeHabitacion($reserva, $habitacion)) {
            return back()->with('error', $choque);
        }

        $reserva->update(['habitacion_id' => $habitacion->id]);
        $this->lifecycle->seguimiento($reserva, Auth::user(), 'sistema', "Habitación asignada: {$habitacion->numero}.");

        $aviso = $habitacion->tipo !== $reserva->tipo_habitacion
            ? " Ojo: la habitación es {$habitacion->tipo} y la reserva pedía {$reserva->tipo_habitacion}."
            : '';

        return back()->with('success', "Habitación {$habitacion->numero} asignada a la reserva.{$aviso}");
    }

    /** Mensaje de conflicto si la habitación ya está tomada en esas fechas. */
    private function choqueDeHabitacion(Reserva $reserva, Habitacion $habitacion): ?string
    {
        $llegada = $reserva->fecha_llegada->copy()->startOfDay();
        $salida  = $reserva->fecha_salida;

        $otra = Reserva::where('empresa_id', self::EMPRESA)
            ->activas()
            ->where('id', '!=', $reserva->id)
            ->where('habitacion_id', $habitacion->id)
            ->where('fecha_llegada', '<', $salida->toDateString())
            ->whereRaw('DATE_ADD(fecha_llegada, INTERVAL GREATEST(noches,1) DAY) > ?', [$llegada->toDateString()])
            ->first();

        if ($otra) {
            return "La habitación {$habitacion->numero} ya está reservada por {$otra->nombre_huesped} "
                . "del {$otra->fecha_llegada->format('d/m')} al {$otra->fecha_salida->format('d/m')} (reserva #{$otra->id}).";
        }

        $estancia = Estancia::where('empresa_id', self::EMPRESA)
            ->where('habitacion_id', $habitacion->id)
            ->whereIn('estado', ['ocupada', 'pendiente', 'confirmada'])
            ->whereDate('checkin_fecha', '<', $salida->toDateString())
            ->whereDate('checkout_fecha', '>', $llegada->toDateString())
            ->with('cliente')
            ->first();

        if ($estancia) {
            return "La habitación {$habitacion->numero} está ocupada por "
                . ($estancia->cliente?->nombre ?? 'un huésped')
                . ' hasta el ' . $estancia->checkout_fecha->format('d/m') . '.';
        }

        return null;
    }

    public function agregarAbono(Request $request, Reserva $reserva)
    {
        $request->validate([
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'required|in:efectivo,yape_plin,pos,transferencia',
            'notas'       => 'nullable|string|max:255',
        ]);

        try {
            $this->lifecycle->agregarAbono($reserva, (float) $request->monto, $request->metodo_pago, $request->notas, Auth::user());
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Abono registrado correctamente.');
    }

    public function update(Request $request, Reserva $reserva)
    {
        if (! $reserva->esActiva()) {
            return back()->with('error', 'Esta reserva ya no se puede editar.');
        }

        $data = $request->validate([
            'nombre_huesped'    => 'required|string|max:255',
            'telefono_huesped'  => 'required|string|max:30',
            'email_huesped'     => 'nullable|email|max:255',
            'documento_huesped' => 'nullable|string|max:30',
            'nacionalidad_huesped' => ['nullable', Rule::in(Nacionalidades::LISTA)],
            'num_pax'           => 'required|integer|min:1|max:20',
            'tipo_habitacion'   => ['required', Rule::in(array_keys($this->tarifario->tiposMeta))],
            'origen'            => ['required', Rule::in(array_keys(config('reservas.origenes')))],
            'precio_noche'      => 'required|numeric|min:0',
            'total'             => 'required|numeric|min:0',
            'notas_huesped'     => 'nullable|string|max:1000',
        ]);

        $telefono = Telefono::normalizar($data['telefono_huesped']);
        if (! Telefono::esValido($telefono)) {
            return back()->withInput()->withErrors(['telefono_huesped' => 'Teléfono inválido. Escríbelo como +51 999 888 777.']);
        }

        $reserva->update([
            'nombre_huesped'    => trim($data['nombre_huesped']),
            'telefono_huesped'  => $telefono,
            'email_huesped'     => $data['email_huesped'] ?? null,
            'documento_huesped' => $this->limpiarDocumento($data['documento_huesped'] ?? null),
            'nacionalidad_huesped' => $data['nacionalidad_huesped'] ?? null,
            'num_pax'           => $data['num_pax'],
            'tipo_habitacion'   => $data['tipo_habitacion'],
            'origen'            => $data['origen'],
            'precio_noche'      => (float) $data['precio_noche'],
            'total'             => (float) $data['total'] ?: ((int) $reserva->noches * (float) $data['precio_noche']),
            'notas_huesped'     => $data['notas_huesped'] ?? null,
        ]);

        Historial::log('reserva_editada', 'Reserva ' . $reserva->nombre_huesped . ' — ' . $reserva->fecha_llegada->format('d/m/Y'), 'Reserva', $reserva->id);

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva actualizada correctamente.');
    }

    /* ── Acciones del ciclo de vida ─────────────────────────────── */

    public function contactado(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'canal'  => ['required', Rule::in(array_keys(config('reservas.canales_seguimiento')))],
            'nota'   => 'nullable|string|max:1000',
            'proximo_seguimiento_at' => 'nullable|date',
        ]);

        try {
            $this->lifecycle->marcarContactado(
                $reserva, Auth::user(), $data['canal'], $data['nota'] ?? null,
                ! empty($data['proximo_seguimiento_at']) ? Carbon::parse($data['proximo_seguimiento_at']) : null
            );
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Contacto registrado.');
    }

    public function seguimiento(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'canal'  => ['required', Rule::in(array_keys(config('reservas.canales_seguimiento')))],
            'nota'   => 'required|string|max:1000',
            'proximo_seguimiento_at' => 'nullable|date',
        ]);

        $this->lifecycle->seguimiento(
            $reserva, Auth::user(), $data['canal'], $data['nota'],
            ! empty($data['proximo_seguimiento_at']) ? Carbon::parse($data['proximo_seguimiento_at']) : null
        );

        return back()->with('success', 'Seguimiento guardado.');
    }

    public function noShow(Request $request, Reserva $reserva)
    {
        $request->validate(['motivo' => 'nullable|string|max:255']);

        try {
            $this->lifecycle->marcarNoShow($reserva, Auth::user(), $request->motivo ?: 'Marcado por recepción');
        } catch (TransicionInvalidaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva marcada como no-show.');
    }

    public function cancelar(Request $request, Reserva $reserva)
    {
        $request->validate([
            'con_cargo' => 'required|boolean',
            'motivo'    => 'nullable|string|max:255',
        ]);

        try {
            $this->lifecycle->cancelar($reserva, $request->boolean('con_cargo'), Auth::user(), $request->motivo);
        } catch (TransicionInvalidaException | \DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('reservas.index')->with('success', $request->boolean('con_cargo') ? 'Reserva cancelada con cargo.' : 'Reserva cancelada sin cargo.');
    }

    public function reprogramar(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'fecha_llegada' => 'required|date',
            'hora_llegada'  => 'required|date_format:H:i',
            'noches'        => 'required|integer|min:1|max:365',
            'motivo'        => 'nullable|string|max:255',
            'confirmar_fecha' => 'nullable|boolean',
        ]);

        $llegada = Carbon::parse($data['fecha_llegada'])->startOfDay();
        if (($msg = $this->fechaFueraDeRango($llegada)) && ! $request->boolean('confirmar_fecha')) {
            return back()->withInput()->withErrors(['fecha_llegada' => $msg])->with('confirmar_fecha_requerida', true);
        }

        $forzar = $request->filled('override_motivo') && $this->puedeForzarDisponibilidad();

        try {
            $this->lifecycle->reprogramar($reserva, $llegada, $data['hora_llegada'], (int) $data['noches'], Auth::user(), $data['motivo'] ?? null, $forzar);
        } catch (SinDisponibilidadException $e) {
            if (! $this->puedeForzarDisponibilidad()) {
                return back()->withInput()->with('error', $e->getMessage()
                    . ' Pide a un administrador que la reprograme igual si es necesario.');
            }
            return back()->withInput()
                ->withErrors(['override_motivo' => $e->getMessage() . ' Explica por qué se reprograma igual.'])
                ->with('confirmar_overbooking_requerido', true);
        } catch (TransicionInvalidaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($forzar) {
            $motivo = trim((string) $request->input('override_motivo'));
            $this->lifecycle->seguimiento($reserva, Auth::user(), 'sistema',
                'Reprogramada SIN cupo disponible por ' . (Auth::user()?->nombre ?? 'un administrador') . ': ' . $motivo);
            Historial::log('reserva_sobreventa', "Reserva #{$reserva->id} reprogramada sin cupo: {$motivo}", 'Reserva', $reserva->id);
        }
        $reserva->update(['early_checkin_cobro' => $this->earlyCheckinCobro($data['hora_llegada'])]);

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva reprogramada.');
    }

    public function convertirCheckin(Request $request, Reserva $reserva)
    {
        $estado = $reserva->estadoEnum();
        if (! $estado->puedeIrA(EstadoReserva::Llego)) {
            return back()->with('error', "Esta reserva está «{$estado->label()}» y no admite check-in.");
        }

        $request->validate([
            'habitacion_id'     => 'nullable|exists:habitaciones,id',
            'tipo_llegada'      => 'required|in:walkin,booking,taxi,horas',
            'pago_ahora'        => 'nullable|numeric|min:0',
            'metodo_pago_ahora' => 'nullable|in:efectivo,yape_plin,pos',
            'documento_huesped' => 'nullable|string|max:30',
            'nacionalidad_huesped' => ['nullable', Rule::in(Nacionalidades::LISTA)],
        ]);

        // Documento y nacionalidad confirmados en el mostrador: se guardan en
        // la reserva y de ahí pasan al cliente.
        $reserva->fill(array_filter([
            'documento_huesped'    => $this->limpiarDocumento($request->documento_huesped),
            'nacionalidad_huesped' => $request->nacionalidad_huesped,
        ]))->save();

        $habitacionId = $reserva->habitacion_id ?? $request->habitacion_id;
        if (! $habitacionId) {
            return back()->with('error', 'Selecciona una habitación para hacer el check-in.');
        }
        $habitacion = Habitacion::findOrFail($habitacionId);

        $pagoAhora     = (float) ($request->pago_ahora ?? 0);
        $totalReserva  = (float) $reserva->total + (float) ($reserva->early_checkin_cobro ?? 0);
        $deudaRestante = max(0, $totalReserva - ($reserva->total_abonado + $pagoAhora));

        $estancia = DB::transaction(function () use ($reserva, $request, $habitacion, $pagoAhora, $deudaRestante, $totalReserva) {
            $cliente = $this->clienteParaReserva($reserva);

            $estancia = Estancia::create([
                'empresa_id'       => self::EMPRESA,
                'cliente_id'       => $cliente->id,
                'habitacion_id'    => $habitacion->id,
                'recepcionista_id' => Auth::id(),
                'checkin_fecha'    => $reserva->fecha_llegada->toDateString(),
                'checkin_hora'     => $reserva->hora_llegada,
                'checkout_fecha'   => $reserva->fecha_salida->toDateString(),
                'checkout_hora'    => '12:00:00',
                'estado'           => 'ocupada',
                'tipo_llegada'     => $request->tipo_llegada,
                'num_huespedes'    => $reserva->num_pax,
                'noches'           => $reserva->noches,
                'precio_primera_noche' => $reserva->precio_primera_noche,
                'metodo_pago'      => $pagoAhora > 0 ? $request->metodo_pago_ahora : null,
                'monto_cancelado'  => 0,
                'monto_deuda'      => $deudaRestante > 0 ? $deudaRestante : null,
                'tipo_deuda'       => $deudaRestante > 0 ? 'cliente_debe' : null,
            ]);

            if ($pagoAhora > 0 && $request->metodo_pago_ahora) {
                Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $request->metodo_pago_ahora,
                    'monto'            => $pagoAhora,
                ]);
            }

            if (! $reserva->habitacion_id) {
                $reserva->update(['habitacion_id' => $habitacion->id]);
            }

            // Vincula, pasa a «llego» y aplica los abonos como pagos previos.
            $this->lifecycle->registrarLlegada($reserva, $estancia, Auth::user());

            // La cuenta parte del valor de la reserva: cada pago posterior,
            // sea el saldo completo o una noche a la vez, la va bajando.
            $estancia->abrirCuenta($totalReserva, "Reserva {$reserva->codigo} · {$reserva->noches} noche(s)");

            $habitacion->update(['estado' => 'ocupada']);

            return $estancia;
        });

        return redirect()->route('habitaciones.checkout')
            ->with('success', "Check-in realizado — Hab. {$habitacion->numero} — {$reserva->nombre_huesped}.");
    }

    /** JSON para el formulario de check-in: reservas que esperan a este huésped. */
    /**
     * Voucher en PDF para mandarle al huésped por WhatsApp. Lleva el código
     * que va a dictar al llegar y los enlaces para llegar al hostel.
     */
    public function voucher(Reserva $reserva, VoucherReserva $voucher)
    {
        abort_unless($reserva->empresa_id === Auth::user()->empresa_id, 403);

        return $voucher->pdf($reserva)->download($voucher->nombreArchivo($reserva));
    }

    public function coincidencias(Request $request)
    {
        $request->validate([
            'documento' => 'nullable|string|max:30',
            'telefono'  => 'nullable|string|max:30',
            'nombre'    => 'nullable|string|max:255',
        ]);

        $documento = $request->query('documento');
        $telefono  = $request->query('telefono');
        $nombre    = $request->query('nombre');

        $lista = $this->coincidencias->paraCheckin($documento, $telefono, $nombre)
            ->map(fn (Reserva $r) => $this->payloadCheckin(
                $r,
                $this->coincidencias->motivo($r, $documento, $telefono, $nombre)
            ))->values();

        return response()->json($lista);
    }

    /**
     * El huésped llega y dicta su código. Devuelve la reserva en el mismo
     * formato que /reservas/coincidencias, así el formulario de check-in la
     * usa con el mismo código de siempre.
     */
    public function porCodigo(Request $request)
    {
        $request->validate(['codigo' => 'required|string|max:20']);

        if (! CodigoReserva::pareceCodigo($request->query('codigo'))) {
            return response()->json(['reserva' => null, 'error' => 'Ese no parece un código de reserva.'], 200);
        }

        $reserva = Reserva::where('empresa_id', self::EMPRESA)
            ->porCodigo($request->query('codigo'))
            ->with(['habitacion', 'abonos'])
            ->first();

        if (! $reserva) {
            return response()->json(['reserva' => null, 'error' => 'No hay ninguna reserva con ese código.'], 200);
        }

        return response()->json([
            'reserva' => $this->payloadCheckin($reserva, 'Código ' . $reserva->codigo),
            // El formulario avisa si ya se usó o se canceló, en vez de dejar
            // que recepción intente vincularla y choque con la validación.
            'usable'  => $reserva->estadoEnum()->puedeIrA(EstadoReserva::Llego),
        ]);
    }

    /* ── Helpers ────────────────────────────────────────────────── */

    /** @return array<string, mixed> */
    private function payloadCheckin(Reserva $r, ?string $motivo = null): array
    {
        $meta = $this->tarifario->tiposMeta[$r->tipo_habitacion] ?? null;

        return [
            'id'            => $r->id,
            'codigo'        => $r->codigo,
            'nombre'        => $r->nombre_huesped,
            'documento'     => $r->documento_huesped,
            'nacionalidad'  => $r->nacionalidad_huesped,
            'telefono'      => $r->telefono_huesped,
            'fecha_llegada' => $r->fecha_llegada->format('d/m/Y'),
            'hora_llegada'  => substr((string) $r->hora_llegada, 0, 5),
            'noches'        => (int) $r->noches,
            'num_pax'       => (int) $r->num_pax,
            'tipo'          => $r->tipo_habitacion,
            'tipo_label'    => $meta['label'] ?? ucfirst(str_replace('_', ' ', (string) $r->tipo_habitacion)),
            'habitacion_id' => $r->habitacion_id,
            'habitacion'    => $r->habitacion?->numero,
            'precio_noche'  => (float) $r->precio_noche,
            'precio_primera_noche' => $r->precio_primera_noche !== null ? (float) $r->precio_primera_noche : null,
            'total'         => (float) $r->total + (float) ($r->early_checkin_cobro ?? 0),
            'abonado'       => $r->total_abonado,
            'por_pagar'     => $r->por_pagar,
            'estado'        => $r->estado,
            'estado_label'  => $r->estadoEnum()->label(),
            'motivo'        => $motivo,
            'url'           => route('reservas.show', $r),
        ];
    }

    private function tiposVendibles()
    {
        $existentes = Habitacion::where('empresa_id', self::EMPRESA)
            ->select('tipo')->selectRaw('MIN(precio_noche) as precio_base')->selectRaw('MIN(precio_primera_noche) as precio_primera')
            ->groupBy('tipo')->get()->keyBy('tipo');

        return collect($this->tarifario->tiposMeta)
            ->filter(fn ($meta, $key) => isset($existentes[$key]))
            ->map(fn ($meta, $key) => (object) [
                'tipo'           => $key,
                'label'          => $meta['label'],
                'pax'            => $meta['pax'],
                'precio_base'    => (float) $existentes[$key]->precio_base,
                'precio_primera' => $existentes[$key]->precio_primera !== null ? (float) $existentes[$key]->precio_primera : null,
            ])->values();
    }

    /** Solo admin/empleado pueden registrar por encima de la disponibilidad. */
    private function puedeForzarDisponibilidad(): bool
    {
        return in_array(Auth::user()?->rol, ['admin', 'empleado'], true);
    }

    private function fechaFueraDeRango(Carbon $llegada): ?string
    {
        $min = today()->addDays((int) config('reservas.llegada_min_dias'));
        $max = today()->addDays((int) config('reservas.llegada_max_dias'));
        if ($llegada->lt($min)) {
            return 'La fecha de llegada ya pasó (' . $llegada->format('d/m/Y') . '). Confirma que es correcta.';
        }
        if ($llegada->gt($max)) {
            return 'La fecha de llegada está a más de un año (' . $llegada->format('d/m/Y') . '). Confirma que es correcta.';
        }
        return null;
    }

    /**
     * Cobro por entrar antes de la 1:00 PM. Misma regla que el check-in
     * directo (calcularEarlyFee en clientes/create): S/5 por hora empezada
     * entre la llegada y la 1:00 PM, y solo desde las 07:00.
     *
     * Antes de las 07:00 no hay early check-in: el día hotelero va de 07:00 a
     * 07:00, así que llegar de madrugada es llegar tarde a la noche anterior.
     * Sin ese corte una reserva para las 00:00 se cobraba como 13 horas de
     * anticipación (S/65 sobre una noche de S/80).
     */
    private function earlyCheckinCobro(string $horaLlegada): ?float
    {
        return \App\Support\EarlyCheckin::cobro($horaLlegada);
    }

    private function limpiarDocumento(?string $doc): ?string
    {
        $doc = strtoupper(trim((string) $doc));
        return $doc === '' ? null : $doc;
    }

    /** El cliente que ya tenemos registrado con el documento de la reserva, si existe. */
    private function clienteConocido(Reserva $reserva): ?Cliente
    {
        if (! $reserva->documento_huesped) {
            return null;
        }

        return Cliente::where('empresa_id', self::EMPRESA)
            ->where('numero_documento', $reserva->documento_huesped)->first();
    }

    /** Cliente para el check-in desde reserva: por documento primero, luego por nombre. */
    private function clienteParaReserva(Reserva $reserva): Cliente
    {
        $cliente = $this->clienteConocido($reserva);
        $cliente ??= Cliente::where('empresa_id', self::EMPRESA)
            ->where('nombre', $reserva->nombre_huesped)->first();

        $tipoDoc = $reserva->documento_huesped
            ? (preg_match('/^\d{8}$/', $reserva->documento_huesped) ? 'dni' : 'otro')
            : null;

        if ($cliente) {
            // Solo se completa lo que faltaba; la nacionalidad sí se actualiza
            // porque es lo que el huésped acaba de confirmar en el mostrador.
            $cliente->update(array_filter([
                'telefono' => $cliente->telefono ?: $reserva->telefono_huesped,
                'whatsapp' => $cliente->whatsapp ?: $reserva->telefono_huesped,
                'email'    => $cliente->email ?: $reserva->email_huesped,
                'numero_documento' => $cliente->numero_documento ?: $reserva->documento_huesped,
                'tipo_documento'   => $cliente->tipo_documento ?: $tipoDoc,
                'nacionalidad'     => $reserva->nacionalidad_huesped ?: $cliente->nacionalidad,
            ]));
            return $cliente;
        }

        return Cliente::create([
            'empresa_id'       => self::EMPRESA,
            'nombre'           => $reserva->nombre_huesped,
            'telefono'         => $reserva->telefono_huesped,
            'whatsapp'         => $reserva->telefono_huesped,
            'email'            => $reserva->email_huesped,
            'nacionalidad'     => $reserva->nacionalidad_huesped,
            'tipo_documento'   => $tipoDoc,
            'numero_documento' => $reserva->documento_huesped,
        ]);
    }
}
