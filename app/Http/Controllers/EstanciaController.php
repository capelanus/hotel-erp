<?php

namespace App\Http\Controllers;

use App\Models\Estancia;
use App\Models\Cliente;
use App\Models\Habitacion;
use App\Models\Turno;
use App\Models\Historial;
use App\Models\Pago;
use App\Models\CargoEstancia;
use App\Models\Gasto;
use App\Models\ReporteLimpieza;
use App\Models\AbonoReserva;
use App\Models\NocheGuardada;
use App\Services\NochesGuardadas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\Usuario;
use App\Models\MigRegistroHuesped;
use App\Models\MigTipoDocumento;
use App\Services\MigracionDocumentoService;
use App\Exceptions\DocumentoMigracionException;
use App\Models\MigAccesoLog;
use App\Models\Reserva;
use App\Enums\EstadoReserva;
use App\Rules\MontoCobrable;
use App\Rules\NombreDeHuesped;
use App\Services\ReservaLifecycle;
use App\Services\AvisosLimpieza;
use Illuminate\Validation\Rule;

class EstanciaController extends Controller
{


public function index()
{
    $fechaInicio = request('fecha_inicio')
        ? Carbon::parse(request('fecha_inicio'))->startOfDay()
        : now()->startOfDay();

    $fechaFin = request('fecha_fin')
        ? Carbon::parse(request('fecha_fin'))->endOfDay()
        : now()->endOfDay();

    $checkins = Estancia::with(['cliente', 'habitacion'])
        ->whereDate('checkin_fecha', '<=', $fechaFin->toDateString())
        ->where(function($q) use ($fechaInicio) {
            $q->whereNull('checkout_fecha')
              ->orWhereDate('checkout_fecha', '>=', $fechaInicio->toDateString());
        })
        ->get();

    $checkouts = Estancia::with(['cliente', 'habitacion'])
        ->whereNotNull('checkout_fecha')
        ->whereDate('checkout_fecha', '>=', $fechaInicio->toDateString())
        ->whereDate('checkout_fecha', '<=', $fechaFin->toDateString())
        ->get();

    // Habitaciones
    $habitaciones = Habitacion::orderBy('numero')->get();

    // Datos para Gantt: si no hay estancias reales, usamos datos ficticios
    $ganttData = [];
    if($checkins->isEmpty()) {
        // Datos de prueba
        foreach ($habitaciones as $habitacion) {
            $ganttData[$habitacion->numero] = [
                [
                    'x' => now()->subDays(rand(1,5))->format('Y-m-d H:i'),
                    'x2' => now()->addDays(rand(1,5))->format('Y-m-d H:i'),
                    'y' => $habitacion->numero
                ]
            ];
        }
    } else {
        // Datos reales
        foreach ($habitaciones as $habitacion) {
            $ganttData[$habitacion->numero] = [];
            $estanciasHabitacion = $checkins->where('habitacion_id', $habitacion->id);

            foreach ($estanciasHabitacion as $estancia) {
                $checkin = Carbon::parse($estancia->checkin_fecha);
                $checkout = $estancia->checkout_fecha ? Carbon::parse($estancia->checkout_fecha) : now();

                $startDate = $checkin->copy()->lt($fechaInicio) ? $fechaInicio->copy() : $checkin->copy();
                $endDate = $checkout->copy()->gt($fechaFin) ? $fechaFin->copy() : $checkout->copy();

                $ganttData[$habitacion->numero][] = [
                    'x' => $startDate->format('Y-m-d H:i'),
                    'x2' => $endDate->format('Y-m-d H:i'),
                    'y' => $habitacion->numero
                ];
            }
        }
    }

    // Colores fijos por habitación
    $roomColors = [
        1 => '#1f77b4', 2 => '#ff7f0e', 3 => '#2ca02c', 4 => '#d62728',
        5 => '#9467bd', 6 => '#8c564b', 7 => '#e377c2', 8 => '#7f7f7f',
    ];

    return view('estancias.index', compact(
        'checkins', 'checkouts', 'fechaInicio', 'fechaFin', 'habitaciones', 'ganttData', 'roomColors'
    ));
}


  



    public function create()
    {
        $clientes = Cliente::orderBy('nombre')->get();
        $habitaciones = Habitacion::where('estado', 'disponible')->orderBy('numero')->get();

        return view('estancias.create', compact('clientes', 'habitaciones'));
    }

   

    /** «1 h 15 min», «40 min», «2 h» — para leer en el historial. */
    private function duracionLegible(int $minutos): string
    {
        $h = intdiv($minutos, 60);
        $m = $minutos % 60;

        return trim(($h ? $h . ' h ' : '') . ($m ? $m . ' min' : ''));
    }

    public function checkout(Request $request, Estancia $estancia)
    {
        if ($estancia->empresa_id !== Auth::user()->empresa_id) {
            abort(403);
        }

        if ($estancia->estado === 'finalizada') {
            return back()->with('info', 'La estancia ya estaba finalizada.');
        }

        $pagoCheckout  = (float) ($request->input('pago_checkout', 0));
        $metodoPago    = $request->input('metodo_pago_checkout');

        /* El huésped se va antes de la fecha que pagó y el hotel le guarda las
           noches no usadas. Se valida aquí, antes de cerrar la estancia, para
           no finalizarla y después descubrir que el crédito no se pudo crear. */
        $guardarNoches = $request->boolean('guardar_noches');
        if ($guardarNoches) {
            $request->validate([
                'noches_guardadas'       => ['required', 'integer', 'min:1', 'max:' . max(1, (int) $estancia->noches)],
                'monto_noches_guardadas' => ['required', 'numeric', 'min:1'],
                'motivo_noches_guardadas'=> ['required', 'string', 'min:5', 'max:200'],
                'dias_noches_guardadas'  => ['nullable', 'integer', 'min:1', 'max:' . NocheGuardada::DIAS_MAXIMOS],
            ], [
                'noches_guardadas.max'            => 'No puedes guardar más noches de las que tenía la estadía.',
                'monto_noches_guardadas.min'      => 'Indica cuánto dinero representa la noche guardada.',
                'motivo_noches_guardadas.required'=> 'Escribe por qué se le guarda la noche.',
                'dias_noches_guardadas.max'       => 'El máximo de vigencia es ' . NocheGuardada::DIAS_MAXIMOS . ' días.',
            ]);

            // No se puede guardar más plata de la que el huésped pagó.
            $pagado = (float) $estancia->pagos()->sum('monto') + $pagoCheckout;
            if ((float) $request->monto_noches_guardadas > $pagado) {
                return back()->withInput()->withErrors([
                    'monto_noches_guardadas' => 'El huésped pagó S/ ' . number_format($pagado, 2)
                        . '; no se le puede guardar más que eso.',
                ]);
            }
        }

        /* La salida prevista se guarda ANTES de cerrar: el cierre sobrescribe
           checkout_fecha/hora con la hora real y sin esto ya no se puede saber
           si el huésped salió antes de lo que pagó. */
        $salidaPrevista = Carbon::parse(
            substr((string) $estancia->getRawOriginal('checkout_fecha'), 0, 10) . ' '
            . ($estancia->getRawOriginal('checkout_hora') ?: '12:00')
        );

        DB::transaction(function () use ($estancia, $pagoCheckout, $metodoPago) {
            // Registrar pago adicional al checkout si se indicó
            if ($pagoCheckout > 0 && $metodoPago) {
                Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $metodoPago,
                    'monto'            => $pagoCheckout,
                ]);
                $estancia->recalcularTotalPagado();

                /* Lo cobrado al salir por encima del saldo es late checkout
                   u otro extra que se cobró ahí mismo: se carga para que la
                   cuenta cierre en cero y no quede como "el hotel debe". */
                $saldo = $estancia->saldo();
                if ($saldo !== null && $saldo < 0) {
                    $estancia->cargar(min($pagoCheckout, -$saldo), CargoEstancia::CHECKOUT, 'Cobrado al salir (late checkout / extras)');
                }
            }

            $estancia->estado                    = 'finalizada';
            $estancia->recepcionista_checkout_id = Auth::id();
            $estancia->checkout_fecha            = Carbon::today()->toDateString();
            $estancia->checkout_hora             = Carbon::now()->format('H:i');
            $estancia->save();

            if ($estancia->habitacion) {
                $estancia->habitacion->update(['estado' => 'mantenimiento']);
            }
        });

        $nombreCliente = $estancia->cliente?->nombre ?? 'desconocido';
        $numHab = $estancia->habitacion?->numero ?? $estancia->habitacion_id;
        $tipoLabels = ['walkin' => 'Noche', 'taxi' => 'Taxi', 'horas' => 'Horas', 'booking' => 'Booking'];
        $tipoLabel  = $tipoLabels[$estancia->tipo_llegada] ?? $estancia->tipo_llegada;

        // Quince minutos de margen: salir a las 11:50 con salida a las 12:00
        // es una salida normal, no una anticipada.
        $minutosAntes = (int) Carbon::now()->diffInMinutes($salidaPrevista, false);
        $avisoSalida = $minutosAntes >= 15
            ? ' · ⚠ salió ' . $this->duracionLegible($minutosAntes) . ' antes de la hora'
            : '';

        Historial::log(
            'check_out',
            $nombreCliente . ' — hab. ' . $numHab . ' · ' . $tipoLabel
                . ' · salida prevista ' . $salidaPrevista->format('d/m H:i')
                . $avisoSalida
                . ' · hab. pasa a limpieza',
            'Estancia',
            $estancia->id
        );

        ReporteLimpieza::firstOrCreate(
            ['habitacion_id' => $estancia->habitacion_id, 'estado' => 'pendiente'],
            ['empresa_id' => 1, 'iniciado_por_id' => Auth::id()]
        );

        // Aviso por WhatsApp a limpieza. Nunca debe frenar el check-out.
        try {
            if ($estancia->habitacion) {
                app(AvisosLimpieza::class)->habitacionParaLimpiar($estancia->habitacion, $estancia, 'check-out');
            }
        } catch (\Throwable $e) {
            Log::warning('Aviso de limpieza por WhatsApp no encolado: ' . $e->getMessage());
        }

        $aviso = '';
        if ($guardarNoches) {
            $noche = app(NochesGuardadas::class)->crearDesdeEstancia(
                $estancia,
                (int) $request->noches_guardadas,
                (float) $request->monto_noches_guardadas,
                $request->motivo_noches_guardadas,
                $request->filled('dias_noches_guardadas') ? (int) $request->dias_noches_guardadas : null,
                Auth::user()
            );
            $aviso = ' Se le guardaron ' . $noche->noches . ' noche(s) por S/ '
                . number_format((float) $noche->monto, 2) . ', válidas hasta el '
                . $noche->vence_at->format('d/m/Y') . '.';
        }

        return back()->with('success', 'Check-out realizado. Habitación marcada como "limpieza".' . $aviso);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipo_llegada'     => 'required|string|in:walkin,booking,taxi,horas',
            'nombre'           => ['required', 'string', 'max:255', new NombreDeHuesped()],
            'email'            => 'nullable|email',
            'telefono'         => 'nullable|string|max:20',
            'nacionalidad'     => 'nullable|string|max:100',
            'tipo_documento'   => 'nullable|string|max:50',
            // El documento es obligatorio en las estadías por noche: sin él no
            // hay registro de huéspedes para Migraciones. Las de horas no lo piden.
            'numero_documento' => ['required_unless:tipo_llegada,horas', 'nullable', 'string', 'max:20'],
            'whatsapp'         => 'nullable|string|max:20',
            'habitacion_id'    => 'required|exists:habitaciones,id',
            'num_huespedes'    => 'required|integer|min:1',
            'noches'           => 'nullable|integer|min:1',
            'checkout_fecha'   => 'required|date',
            'checkout_hora'    => 'required|date_format:H:i',
            'metodo_pago'      => 'required|string|in:efectivo,yape_plin,pos',
            'monto_cancelado'  => ['nullable', 'numeric', 'min:0', new MontoCobrable()],
            'metodo_pago_2'    => 'nullable|string|in:efectivo,yape_plin,pos|required_with:monto_pago_2',
            'monto_pago_2'     => ['nullable', 'numeric', 'min:0.01', 'required_with:metodo_pago_2', new MontoCobrable()],
            'tipo_deuda'       => 'nullable|string|in:cliente_debe,hotel_debe',
            'monto_deuda'      => 'nullable|numeric|min:0',
            'comision_taxi'       => 'nullable|numeric|min:0',
            'comision_metodo'     => 'nullable|string|in:' . implode(',', array_keys(Gasto::METODOS)),
            'taxista_paga'        => 'nullable|boolean',
            'taxista_id'          => 'nullable|exists:taxistas,id',
            'desayuno'            => 'nullable|boolean',
            'desayuno_cantidad'   => 'nullable|integer|min:1|max:20',
            'desayuno_hora'       => 'nullable|date_format:H:i',
            'desayuno_agrandado'  => 'nullable|integer|min:0|max:20',
            'desayuno_precio'     => 'nullable|numeric|min:0',
            'reserva_id'          => 'nullable|integer|exists:reservas,id',
            'reserva_ignorada_id' => 'nullable|integer|exists:reservas,id',
            'noche_guardada_id'   => 'nullable|integer|exists:noches_guardadas,id',
        ]);

        // Check-in desde una reserva detectada en el formulario: se valida
        // antes de crear nada para no dejar una estancia huérfana.
        $reservaVinculada = null;
        if ($request->filled('reserva_id')) {
            $reservaVinculada = Reserva::find($request->reserva_id);
            if (! $reservaVinculada || ! $reservaVinculada->estadoEnum()->puedeIrA(EstadoReserva::Llego)) {
                return back()->withInput()->withErrors([
                    'reserva_id' => 'La reserva #' . $request->reserva_id . ' ya no admite check-in'
                        . ($reservaVinculada ? ' (está «' . $reservaVinculada->estadoEnum()->label() . '»).' : '.'),
                ]);
            }
        }

        // Noche guardada que el huésped viene a usar: igual que la reserva, se
        // comprueba antes de crear la estancia.
        $nocheGuardada = null;
        if ($request->filled('noche_guardada_id')) {
            $nocheGuardada = NocheGuardada::find($request->noche_guardada_id);
            if (! $nocheGuardada || ! $nocheGuardada->estaDisponible()) {
                return back()->withInput()->withErrors([
                    'noche_guardada_id' => 'Esa noche guardada ya no se puede usar'
                        . ($nocheGuardada ? ' (está «' . $nocheGuardada->estadoLabel() . '»).' : '.'),
                ]);
            }
        }

        // ── Registro de Huéspedes Extranjeros — Migraciones (D.S. 011-2024-IN) ──
        // Bloqueo duro: un huésped no peruano no puede cerrar el check-in sin su
        // registro migratorio completo y documento adjunto, salvo excepción de
        // supervisor (rol admin) con motivo, que queda marcada en el panel.
        $esExtranjero = $request->filled('nacionalidad') && $request->nacionalidad !== 'Peruana';
        $excepcionSupervisor = $esExtranjero
            && Auth::user()->rol === 'admin'
            && $request->boolean('mig_excepcion');

        $migDocumentoProcesado = null;

        if ($esExtranjero && $excepcionSupervisor) {
            $request->validate([
                'mig_excepcion_motivo' => 'required|string|max:500',
            ], [
                'mig_excepcion_motivo.required' => 'Indica el motivo de la excepción de supervisor.',
            ]);
        } elseif ($esExtranjero) {
            $request->validate([
                'mig_tipo_documento'      => ['required', Rule::exists('mig_tipo_documento', 'codigo')->where('activo', true)],
                'mig_numero_documento'    => ['required', 'string', 'max:32'],
                'mig_fecha_caducidad_doc' => ['required', 'date', 'after:checkout_fecha'],
                'mig_nacionalidad_iso3'   => ['required', Rule::exists('mig_nacionalidad', 'iso3')->where('activo', true), 'not_in:PER'],
                'mig_nombres'             => ['required', 'string', 'min:2', 'max:120', 'regex:/^[\p{L}\s\'\-]+$/u'],
                'mig_apellido_paterno'    => ['required', 'string', 'min:2', 'max:80', 'regex:/^[\p{L}\s\'\-]+$/u'],
                'mig_apellido_materno'    => ['nullable', 'string', 'max:80', 'regex:/^[\p{L}\s\'\-]+$/u'],
                'mig_sexo'                => ['required', Rule::in(['M', 'F'])],
                'mig_fecha_nacimiento'    => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . now()->subYears(120)->toDateString()],
                'mig_documento'           => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:20480'],
                'mig_confirmo_legible'    => ['accepted'],
            ], [
                'mig_tipo_documento.required'      => 'Selecciona el tipo de documento del huésped extranjero.',
                'mig_numero_documento.required'    => 'Ingresa el número de documento del huésped extranjero.',
                'mig_fecha_caducidad_doc.required' => 'Ingresa la fecha de caducidad del documento.',
                'mig_fecha_caducidad_doc.after'    => 'El documento vence antes de la salida del huésped.',
                'mig_nacionalidad_iso3.required'   => 'Selecciona la nacionalidad en el bloque de Migraciones.',
                'mig_nacionalidad_iso3.not_in'     => 'Un huésped peruano no va en este registro.',
                'mig_nombres.required'             => 'Ingresa los nombres tal como aparecen en el documento.',
                'mig_nombres.regex'                => 'Revisa los nombres (solo letras).',
                'mig_apellido_paterno.required'    => 'Ingresa el apellido paterno.',
                'mig_apellido_paterno.regex'       => 'Revisa el apellido paterno (solo letras).',
                'mig_apellido_materno.regex'       => 'Revisa el apellido materno (solo letras).',
                'mig_sexo.required'                => 'Selecciona el sexo del huésped.',
                'mig_fecha_nacimiento.required'    => 'Ingresa la fecha de nacimiento.',
                'mig_fecha_nacimiento.before_or_equal' => 'Fecha de nacimiento inválida.',
                'mig_fecha_nacimiento.after_or_equal'  => 'Fecha de nacimiento inválida.',
                'mig_documento.required' => 'Adjunta una foto o PDF del documento del huésped extranjero.',
                'mig_documento.mimes'    => 'Sube una foto (JPG/PNG) o un PDF del documento.',
                'mig_confirmo_legible.accepted' => 'Confirma que el documento se lee correctamente antes de guardar.',
            ]);

            $tipoDoc = MigTipoDocumento::find($request->mig_tipo_documento);
            $numNormalizado = strtoupper(trim($request->mig_numero_documento));
            if ($tipoDoc?->regex && !preg_match('#' . $tipoDoc->regex . '#', $numNormalizado)) {
                return back()->withErrors([
                    'mig_numero_documento' => "El número no tiene el formato de un {$tipoDoc->nombre}.",
                ])->withInput();
            }

            // Se procesa el documento ANTES de escribir en la base de datos:
            // si falla la compresión a ≤1MB, no queremos Cliente/Estancia huérfanos.
            try {
                $migDocumentoProcesado = app(MigracionDocumentoService::class)
                    ->procesar($request->file('mig_documento'), 0);
            } catch (DocumentoMigracionException $e) {
                return back()->withErrors(['mig_documento' => $e->getMessage()])->withInput();
            }
        }

        $nombreCliente = $request->nombre;

        // Buscar cliente existente por DNI o crear uno nuevo
        $cliente = null;
        if ($request->numero_documento) {
            $cliente = Cliente::where('empresa_id', Auth::user()->empresa_id)
                ->where('numero_documento', $request->numero_documento)
                ->first();
        }

        if ($cliente) {
            // Actualizar datos si han cambiado
            $cliente->update([
                'nombre'         => $nombreCliente ?: $cliente->nombre,
                'email'          => $request->email ?: $cliente->email,
                'telefono'       => $request->telefono ?: $cliente->telefono,
                'nacionalidad'   => $request->nacionalidad ?: $cliente->nacionalidad,
                'tipo_documento' => $request->tipo_documento ?: $cliente->tipo_documento,
                'whatsapp'       => $request->whatsapp ?: $cliente->whatsapp,
            ]);
        } else {
            $cliente = Cliente::create([
                'empresa_id'       => Auth::user()->empresa_id,
                'nombre'           => $nombreCliente,
                'email'            => $request->email,
                'telefono'         => $request->telefono,
                'nacionalidad'     => $request->nacionalidad,
                'tipo_documento'   => $request->tipo_documento,
                'numero_documento' => $request->numero_documento,
                'whatsapp'         => $request->whatsapp,
            ]);
        }

        $estancia = Estancia::create([
            'empresa_id'       => Auth::user()->empresa_id,
            'cliente_id'       => $cliente->id,
            'habitacion_id'    => $request->habitacion_id,
            'checkin_fecha'    => (now()->hour < 7 ? today()->subDay() : today())->toDateString(),
            'checkin_hora'     => Carbon::now()->format('H:i'),
            'checkout_fecha'   => $request->checkout_fecha,
            'checkout_hora'    => $request->checkout_hora,
            'estado'           => 'ocupada',
            'tipo_llegada'     => $request->tipo_llegada,
            'recepcionista_id' => Auth::id(),
            'num_huespedes'    => $request->num_huespedes,
            'noches'               => $request->noches,
            'precio_primera_noche' => $request->filled('precio_primera_noche') ? (float) $request->precio_primera_noche : null,
            'metodo_pago'          => $request->metodo_pago,
            'monto_cancelado'  => $request->monto_cancelado ?? 0,
            'tipo_deuda'       => $request->tipo_deuda,
            'monto_deuda'      => $request->monto_deuda,
            'comision_taxi'      => $request->tipo_llegada === 'taxi' ? ($request->comision_taxi ?: null) : null,
            'taxista_id'         => $request->tipo_llegada === 'taxi' ? ($request->taxista_id ?: null) : null,
            'desayuno'           => $request->boolean('desayuno'),
            'desayuno_cantidad'  => $request->boolean('desayuno') ? ($request->desayuno_cantidad ?? 1) : null,
            'desayuno_hora'      => $request->boolean('desayuno') ? ($request->desayuno_hora ?? '08:00') : null,
            'desayuno_agrandado' => $request->boolean('desayuno') ? ($request->desayuno_agrandado ?? 0) : null,
            'desayuno_precio'    => $request->boolean('desayuno') ? ($request->desayuno_precio ?? 0) : null,
        ]);

        if ($esExtranjero) {
            $habReg = Habitacion::find($request->habitacion_id);

            if ($excepcionSupervisor) {
                $registroMig = MigRegistroHuesped::create([
                    'estancia_id'          => $estancia->id,
                    'cliente_id'           => $cliente->id,
                    'habitacion'           => $habReg?->numero,
                    'fecha_ingreso'        => $estancia->checkin_fecha,
                    'fecha_salida_prevista'=> $estancia->checkout_fecha,
                    'estado'               => MigRegistroHuesped::ESTADO_PENDIENTE,
                    'excepcion_supervisor' => true,
                    'excepcion_usuario_id' => Auth::id(),
                    'observaciones'        => 'Excepción de supervisor en check-in: ' . $request->mig_excepcion_motivo,
                    'created_by'           => Auth::id(),
                ]);
                MigAccesoLog::registrar($registroMig->id, 'EDITAR');
            } elseif ($migDocumentoProcesado) {
                // Reubicar el documento cifrado del folder temporal ("0") al de la estancia real.
                $pathFinal = str_replace('migraciones/0/', "migraciones/{$estancia->id}/", $migDocumentoProcesado['path']);
                \Illuminate\Support\Facades\Storage::disk('local')->move($migDocumentoProcesado['path'], $pathFinal);

                $tarifaTotal = max(0.01, (float) ($request->monto_cancelado ?? 0) + (float) ($request->monto_pago_2 ?? 0) + (float) ($request->monto_deuda ?? 0));

                $registroMig = MigRegistroHuesped::create([
                    'estancia_id'           => $estancia->id,
                    'cliente_id'            => $cliente->id,
                    'tipo_documento'        => $request->mig_tipo_documento,
                    'numero_documento'      => $request->mig_numero_documento,
                    'fecha_caducidad_doc'   => $request->mig_fecha_caducidad_doc,
                    'nacionalidad_iso3'     => $request->mig_nacionalidad_iso3,
                    'nombres'               => $request->mig_nombres,
                    'apellido_paterno'      => $request->mig_apellido_paterno,
                    'apellido_materno'      => $request->mig_apellido_materno,
                    'sexo'                  => $request->mig_sexo,
                    'fecha_nacimiento'      => $request->mig_fecha_nacimiento,
                    'telefono'              => $request->whatsapp ?: $request->telefono,
                    'email'                 => $request->email,
                    'fecha_ingreso'         => $estancia->checkin_fecha,
                    'fecha_salida_prevista' => $estancia->checkout_fecha,
                    'habitacion'            => $habReg?->numero,
                    'tarifa_total'          => $tarifaTotal,
                    'documento_path'        => $pathFinal,
                    'documento_sha256'      => $migDocumentoProcesado['sha256'],
                    'documento_bytes'       => $migDocumentoProcesado['bytes'],
                    'estado'                => MigRegistroHuesped::ESTADO_PENDIENTE,
                    'created_by'            => Auth::id(),
                ]);
                MigAccesoLog::registrar($registroMig->id, 'EDITAR');
            }
        }

        $taxistaPaga = $request->tipo_llegada === 'taxi' && $request->boolean('taxista_paga');

        if (($request->monto_cancelado ?? 0) > 0 && $request->metodo_pago) {
            Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => Auth::id(),
                'metodo_pago'      => $request->metodo_pago,
                'monto'            => $request->monto_cancelado,
                'tipo'             => $taxistaPaga ? 'pago_taxista' : null,
            ]);
        }
        if (($request->monto_pago_2 ?? 0) > 0 && $request->metodo_pago_2) {
            Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => Auth::id(),
                'metodo_pago'      => $request->metodo_pago_2,
                'monto'            => $request->monto_pago_2,
            ]);
        }
        $estancia->recalcularTotalPagado();

        if ($nocheGuardada) {
            // Si falla (otra caja la canjeó en el mismo segundo), el check-in
            // ya está hecho: se avisa y el crédito queda intacto para resolverlo
            // a mano, en vez de tumbar la estancia.
            try {
                app(NochesGuardadas::class)->usar($nocheGuardada, $estancia, Auth::user());
            } catch (\RuntimeException $e) {
                session()->flash('error', 'Check-in creado, pero la noche guardada no se pudo aplicar: ' . $e->getMessage());
            }
        }

        if ($reservaVinculada) {
            app(ReservaLifecycle::class)->registrarLlegada($reservaVinculada, $estancia, Auth::user());
        } elseif ($request->filled('reserva_ignorada_id')) {
            $ignorada = Reserva::find($request->reserva_ignorada_id);
            if ($ignorada && $ignorada->esActiva()) {
                app(ReservaLifecycle::class)->registrarCheckinIgnorado($ignorada, $estancia, Auth::user());
            }
        }

        // Al final, con todos los pagos ya aplicados (adelantos, noche
        // guardada): la cuenta vale lo pagado más la deuda declarada.
        $estancia->abrirCuenta();

        /* Toda comisión de taxi se registra como gasto, pague el taxista o pague
           el huésped: es plata que sale de la caja (el taxista se la queda al
           entregar, o se le paga en el momento). Así el neto del turno sale de
           restar gastos una sola vez, la comisión aparece en la cuenta del
           taxista, y el ingreso bruto refleja lo que pagó el huésped. */
        if (($request->comision_taxi ?? 0) > 0 && $request->tipo_llegada === 'taxi') {
            $hab = Habitacion::find($request->habitacion_id);

            /* Medio con que se paga la comisión. Si el taxista cobró al huésped
               y se quedó su parte, la comisión va por el mismo medio con que
               entrega el resto (el del pago registrado): así el cierre cuadra en
               ese medio. Si la paga el hotel, recepción elige: puede ser
               distinto del que usó el huésped. */
            $metodoComision = $taxistaPaga
                ? ($request->metodo_pago === 'yape_plin' ? 'yape_plin' : 'efectivo')
                : ($request->input('comision_metodo') ?: 'efectivo');

            Gasto::create([
                'empresa_id'  => Auth::user()->empresa_id,
                'usuario_id'  => Auth::id(),
                'taxista_id'  => $request->taxista_id ?: null,
                'categoria'   => 'comision_taxi',
                'descripcion' => 'Comisión taxi — hab. ' . ($hab?->numero ?? $request->habitacion_id)
                    . ($taxistaPaga ? ' (la retuvo el taxista)' : '')
                    . ' · pagada en ' . mb_strtolower(Gasto::METODOS[$metodoComision]),
                'monto'       => $request->comision_taxi,
                'metodo_pago' => $metodoComision,
                'fecha'       => today()->toDateString(),
            ]);
        }

        Habitacion::find($request->habitacion_id)->update(['estado' => 'ocupada']);

        $hab = Habitacion::find($request->habitacion_id);
        $tipoLabels = ['walkin' => 'Noche', 'taxi' => 'Taxi', 'horas' => 'Horas', 'booking' => 'Booking'];
        $tipoLabel  = $tipoLabels[$request->tipo_llegada] ?? $request->tipo_llegada;
        Historial::log('check_in', $cliente->nombre . ' — hab. ' . ($hab?->numero ?? $request->habitacion_id) . ' · ' . $tipoLabel, 'Estancia', $estancia->id);

        return redirect()->route('clientes.index')
                        ->with('success', 'Cliente y estancia creados correctamente.');
    }


    public function edit(estancia $estancia)
    {
        $clientes = Cliente::orderBy('nombre')->get();
        // incluir la habitación actual y las disponibles
        $habitaciones = Habitacion::where(function($q) use ($estancia) {
            $q->where('estado', 'disponible')
              ->orWhere('id', $estancia->habitacion_id);
        })->orderBy('numero')->get();

        $recepcionistas = \App\Models\Usuario::where('empresa_id', Auth::user()->empresa_id)
            ->whereIn('rol', ['admin', 'empleado', 'recepcionista'])
            ->orderBy('nombre')
            ->get();

        return view('estancias.edit', compact('estancia', 'clientes', 'habitaciones', 'recepcionistas'));
    }


    public function update(Request $request, estancia $estancia)
    {
        $esAdmin = Auth::user()->rol === 'admin';

        $reglas = [
            'nombre'          => 'required|string|max:255',
            'nacionalidad'    => 'nullable|string|max:100',
            'checkout_fecha'  => 'required|date|after_or_equal:' . $estancia->checkin_fecha,
            'checkout_hora'   => 'required|date_format:H:i,H:i:s',
            'tipo_llegada'    => 'nullable|string|in:walkin,booking,taxi,horas',
            'num_huespedes'   => 'nullable|integer|min:1',
            'noches'          => 'nullable|integer|min:1',
            'metodo_pago'     => 'nullable|string|in:efectivo,yape_plin,pos',
            'monto_cancelado' => 'nullable|numeric|min:0',
            'monto_deuda'     => 'nullable|numeric|min:0',
            'tipo_deuda'      => 'nullable|string|in:cliente_debe,hotel_debe',
        ];
        if ($esAdmin) {
            $reglas['checkin_hora']     = 'nullable|date_format:H:i,H:i:s';
            $reglas['recepcionista_id'] = 'nullable|exists:usuarios,id';
        }
        $request->validate($reglas);

        // Construir diff para historial
        $cambios = [];
        $campos = [
            'checkout_fecha'  => ['label' => 'Salida',        'format' => fn($v) => \Carbon\Carbon::parse($v)->format('d/m/Y')],
            'checkout_hora'   => ['label' => 'Hora salida',   'format' => fn($v) => $v],
            'tipo_llegada'    => ['label' => 'Tipo llegada',  'format' => fn($v) => $v],
            'num_huespedes'   => ['label' => 'Huéspedes',     'format' => fn($v) => $v],
            'noches'          => ['label' => 'Noches',        'format' => fn($v) => $v],
            'metodo_pago'     => ['label' => 'Método pago',   'format' => fn($v) => $v],
            'monto_cancelado' => ['label' => 'Monto pagado',  'format' => fn($v) => 'S/. ' . number_format($v, 2)],
            'monto_deuda'     => ['label' => 'Monto deuda',   'format' => fn($v) => 'S/. ' . number_format($v, 2)],
            'tipo_deuda'      => ['label' => 'Tipo deuda',    'format' => fn($v) => $v],
        ];

        foreach ($campos as $campo => $cfg) {
            $viejo = $estancia->getRawOriginal($campo);
            $nuevo = $request->input($campo);
            if ($nuevo !== null && (string)$viejo !== (string)$nuevo) {
                $cambios[] = $cfg['label'] . ': ' . $cfg['format']($viejo) . ' → ' . $cfg['format']($nuevo);
            }
        }

        if ($estancia->cliente) {
            $clienteCampos = [
                'nombre'       => 'Nombre',
                'nacionalidad' => 'Nacionalidad',
            ];
            foreach ($clienteCampos as $campo => $label) {
                $viejo = $estancia->cliente->getRawOriginal($campo);
                $nuevo = $request->input($campo);
                if ($nuevo !== null && (string)$viejo !== (string)$nuevo) {
                    $cambios[] = $label . ': ' . ($viejo ?: '—') . ' → ' . ($nuevo ?: '—');
                }
            }
            $estancia->cliente->update([
                'nombre'       => $request->nombre,
                'nacionalidad' => $request->nacionalidad,
            ]);
        }

        if ($esAdmin && $request->filled('checkin_hora')) {
            $viejoCh = substr($estancia->getRawOriginal('checkin_hora') ?? '', 0, 5);
            $nuevoCh = substr($request->checkin_hora, 0, 5);
            if ($viejoCh !== $nuevoCh) {
                $cambios[] = 'Hora entrada: ' . ($viejoCh ?: '—') . ' → ' . $nuevoCh;
            }
        }

        if ($esAdmin && $request->filled('recepcionista_id')
            && (int)$request->recepcionista_id !== (int)$estancia->recepcionista_id) {
            $viejoNombre = $estancia->recepcionista?->nombre ?? '—';
            $nuevoNombre = \App\Models\Usuario::find($request->recepcionista_id)?->nombre ?? '—';
            $cambios[] = 'Recepcionó: ' . $viejoNombre . ' → ' . $nuevoNombre;
        }

        // Deuda que pide el formulario (con signo), leída antes de que la
        // sincronización de pagos recalcule el saldo.
        $montoDeudaForm = (float) ($request->monto_deuda ?? $estancia->monto_deuda ?? 0);
        $tipoDeudaForm  = $request->tipo_deuda ?? $estancia->tipo_deuda;
        $deudaObjetivo  = $tipoDeudaForm === 'cliente_debe' ? $montoDeudaForm
                        : ($tipoDeudaForm === 'hotel_debe' ? -$montoDeudaForm : 0.0);

        $estancia->update([
            'checkout_fecha'   => $request->checkout_fecha,
            'checkout_hora'    => $request->checkout_hora,
            'checkin_hora'     => $esAdmin && $request->filled('checkin_hora') ? $request->checkin_hora : $estancia->checkin_hora,
            'recepcionista_id' => $esAdmin && $request->filled('recepcionista_id') ? $request->recepcionista_id : $estancia->recepcionista_id,
            'tipo_llegada'    => $request->tipo_llegada    ?? $estancia->tipo_llegada,
            'num_huespedes'   => $request->num_huespedes   ?? $estancia->num_huespedes,
            'noches'          => $request->noches          ?? $estancia->noches,
            'metodo_pago'     => $request->metodo_pago     ?? $estancia->metodo_pago,
            'monto_cancelado' => $request->monto_cancelado ?? $estancia->monto_cancelado,
            'monto_deuda'     => $request->monto_deuda     ?? $estancia->monto_deuda,
            'tipo_deuda'      => $request->tipo_deuda      ?? $estancia->tipo_deuda,
        ]);

        // Si se editó monto_cancelado, sincronizar el pago inicial (check-in)
        if ($request->filled('monto_cancelado')) {
            $pagoInicial = $estancia->pagos()->oldest()->first();
            if ($pagoInicial) {
                $pagoInicial->monto = (float) $request->monto_cancelado;
                $pagoInicial->save();
            } elseif ((float) $request->monto_cancelado > 0) {
                Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $estancia->metodo_pago ?? 'efectivo',
                    'monto'            => (float) $request->monto_cancelado,
                ]);
            }
            $estancia->recalcularTotalPagado();
        }

        /* La deuda del formulario manda (como antes): si con los pagos de
           ahora el saldo no da lo que se escribió, la diferencia queda como
           un ajuste visible en la cuenta, con quién y cuándo. */
        if ($estancia->tieneCuenta()) {
            $ajuste = round($deudaObjetivo - $estancia->saldo(), 2);
            if (abs($ajuste) >= 0.01) {
                $estancia->cargar($ajuste, CargoEstancia::AJUSTE, 'Deuda corregida a mano en la edición del check-in');
            }
        }

        if (!empty($cambios)) {
            $nombre = $estancia->cliente?->nombre ?? 'Estancia #' . $estancia->id;
            $hab    = $estancia->habitacion?->numero ?? $estancia->habitacion_id;
            Historial::log(
                'checkin_editado',
                $nombre . ' — Hab. ' . $hab . ' | ' . implode(' · ', $cambios),
                'Estancia',
                $estancia->id
            );
        }

        return redirect()->route('clientes.index')->with('success', 'Check-in actualizado correctamente.');
    }

    public function destroy(estancia $estancia)
    {
        DB::transaction(function () use ($estancia) {
            // al eliminar, liberar la habitación
            Habitacion::where('id', $estancia->habitacion_id)->update(['estado' => 'disponible']);
            $estancia->delete();
        });

        return redirect()->route('estancias.index')->with('success', 'estancia eliminada correctamente.');
    }

    public function cambioHabitacion()
    {
        $habitacionesOcupadas = Habitacion::where('estado', 'ocupada')
            ->with(['estanciaActiva.cliente'])
            ->orderBy('numero')
            ->get();

        $habitacionesDisponibles = Habitacion::where('estado', 'disponible')
            ->orderBy('numero')
            ->get();

        return view('estancias.cambio-habitacion', compact('habitacionesOcupadas', 'habitacionesDisponibles'));
    }

    public function aplicarCambio(Request $request, Estancia $estancia)
    {
        $request->validate([
            'habitacion_nueva_id' => 'required|exists:habitaciones,id',
            'monto_nueva_noche'   => 'nullable|numeric|min:0',
            // Noches que el huésped añade al cambiarse (una renovación).
            'noches_extra'        => 'nullable|integer|min:0|max:30',
            // Antes el cobro se guardaba sin método ni pago: no llegaba a la
            // caja, al cierre de turno ni a check-ins por día.
            'metodo_pago'         => ['nullable', 'in:efectivo,yape_plin,pos',
                Rule::requiredIf(fn () => (float) $request->monto_nueva_noche > 0)],
            'motivo'              => 'nullable|string|max:500',
        ], [
            'metodo_pago.required' => 'Indica cómo pagó el huésped lo que se cobró en el cambio.',
        ]);

        $habitacionNueva = Habitacion::findOrFail($request->habitacion_nueva_id);

        if ($habitacionNueva->estado !== 'disponible') {
            return back()->with('error', 'La habitación seleccionada ya no está disponible.');
        }

        $monto       = (float) ($request->monto_nueva_noche ?? 0);
        $nochesExtra = (int) ($request->noches_extra ?? 0);

        /* La salida prevista se lee ANTES de cerrar la estancia: el cierre
           la pisa con la hora del cambio y la nueva habitación heredaba esa
           hora (la 307 quedó «saliendo» a las 13:21 del mismo día). */
        $salidaPrevista = Carbon::parse(
            substr((string) $estancia->getRawOriginal('checkout_fecha'), 0, 10) . ' '
            . ($estancia->getRawOriginal('checkout_hora') ?: '12:00')
        );
        $nuevaSalida = $salidaPrevista->copy()->addDays($nochesExtra);

        $nueva = DB::transaction(function () use ($estancia, $habitacionNueva, $monto, $nochesExtra, $salidaPrevista, $nuevaSalida, $request) {
            $hoy = Carbon::today()->toDateString();

            $estancia->estado         = 'finalizada';
            $estancia->checkout_fecha = $hoy;
            $estancia->checkout_hora  = Carbon::now()->format('H:i');
            $estancia->save();

            Habitacion::where('id', $estancia->habitacion_id)->update(['estado' => 'mantenimiento']);

            $nueva = Estancia::create([
                'empresa_id'        => $estancia->empresa_id,
                'cliente_id'        => $estancia->cliente_id,
                'habitacion_id'     => $habitacionNueva->id,
                'recepcionista_id'  => Auth::id(),
                'checkin_fecha'     => $hoy,
                'checkin_hora'      => Carbon::now()->format('H:i'),
                'checkout_fecha'    => $nuevaSalida->toDateString(),
                'checkout_hora'     => $nuevaSalida->format('H:i'),
                'estado'            => 'ocupada',
                'tipo_llegada'      => 'cambio_hab',
                'num_huespedes'     => $estancia->num_huespedes,
                'noches'            => max(1, (int) Carbon::parse($hoy)->diffInDays($nuevaSalida->copy()->startOfDay())),
                'metodo_pago'       => $monto > 0 ? $request->metodo_pago : $estancia->metodo_pago,
                'monto_cancelado'   => 0,
                'tipo_deuda'        => $estancia->tipo_deuda,
                'monto_deuda'       => $estancia->monto_deuda,
            ]);

            /* El saldo viaja con el huésped: la nueva estancia abre su cuenta
               con lo que quedaba pendiente y la anterior queda en cero, así
               la deuda no se cuenta dos veces ni se pierde. */
            if ($estancia->tieneCuenta()) {
                $pendiente = (float) $estancia->saldo();
                $nueva->abrirCuenta($pendiente, 'Saldo traído de la hab. ' . ($estancia->habitacion?->numero ?? '?'));
                if (abs($pendiente) >= 0.01) {
                    $estancia->cargar(-$pendiente, CargoEstancia::TRASLADO, 'Saldo pasado a la hab. ' . $habitacionNueva->numero);
                }
            } else {
                $nueva->abrirCuenta();
            }

            $nombre = $estancia->cliente?->nombre ?? 'desconocido';

            // Noches añadidas al cambiarse: es una renovación, y así se cuenta
            // en check-ins por día y en el cierre de turno.
            $historialRenov = null;
            if ($nochesExtra > 0) {
                $historialRenov = Historial::log('renovacion',
                    $nombre . ' — hab. ' . $habitacionNueva->numero . ' · Noche · prev:' . $salidaPrevista->format('Y-m-d H:i')
                    . ' · hasta ' . $nuevaSalida->format('d/m/Y H:i') . ' · al cambiarse desde la hab. ' . ($estancia->habitacion?->numero ?? '?'),
                    'Estancia', $nueva->id);
            }

            if ($monto > 0) {
                Pago::create([
                    'estancia_id'      => $nueva->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $request->metodo_pago,
                    'monto'            => $monto,
                ]);
                $nueva->recalcularTotalPagado();
                $nueva->cargar($monto,
                    $nochesExtra > 0 ? CargoEstancia::RENOVACION : CargoEstancia::EXTRA,
                    $nochesExtra > 0
                        ? $nochesExtra . ' noche(s) en la hab. ' . $habitacionNueva->numero . ', hasta ' . $nuevaSalida->format('d/m/Y H:i')
                        : 'Cobrado al cambiarse a la hab. ' . $habitacionNueva->numero,
                    $historialRenov?->id);
            }

            $habitacionNueva->update(['estado' => 'ocupada']);

            return $nueva;
        });

        $nombreCliente = $estancia->cliente?->nombre ?? 'desconocido';
        $motivo = $request->motivo ? ' · Motivo: ' . $request->motivo : '';
        $cobro  = $monto > 0 ? ' · cobrado S/ ' . number_format($monto, 2) . ' (' . str_replace('_', ' ', $request->metodo_pago) . ')' : '';
        Historial::log('cambio_hab', $nombreCliente . ' → hab. ' . $habitacionNueva->numero
            . ' · sale ' . $nuevaSalida->format('d/m H:i') . $cobro . $motivo, 'Estancia', $estancia->id);

        ReporteLimpieza::firstOrCreate(
            ['habitacion_id' => $estancia->habitacion_id, 'estado' => 'pendiente'],
            ['empresa_id' => 1, 'iniciado_por_id' => Auth::id()]
        );

        // Aviso por WhatsApp a limpieza: la habitación anterior queda para limpiar.
        try {
            if ($hab = Habitacion::find($estancia->habitacion_id)) {
                app(AvisosLimpieza::class)->habitacionParaLimpiar($hab, $estancia, 'cambio a la hab. ' . $habitacionNueva->numero);
            }
        } catch (\Throwable $e) {
            Log::warning('Aviso de limpieza por WhatsApp no encolado: ' . $e->getMessage());
        }

        return back()->with('success', "Huésped movido a la habitación {$habitacionNueva->numero}. Sale el {$nuevaSalida->format('d/m H:i')}.");
    }

    public function renovaciones()
    {
        $habitaciones = Habitacion::where('estado', 'ocupada')
            ->with(['estanciaActiva.cliente', 'estanciaActiva.reserva', 'estanciaActiva.habitacion'])
            ->orderBy('numero')
            ->get();

        return view('estancias.renovaciones', compact('habitaciones'));
    }

    public function renovar(Request $request, Estancia $estancia)
    {
        $request->validate([
            // Sin días ni horas no hay nada que renovar: antes se podía
            // enviar el formulario vacío y quedaba una "renovación" en el
            // historial que no movió la salida, inflando el contador del día
            // (ver #5299 — hab. 304, misma fecha de entrada y de salida).
            'dias'            => ['nullable', 'integer', 'min:1', 'required_without_all:horas'],
            'horas'           => ['nullable', 'integer', 'min:1', 'required_without_all:dias'],
            'monto_adicional' => ['nullable', 'numeric', 'min:0', new MontoCobrable()],
            'paga_despues'    => 'nullable|boolean',
            // Si paga ahora hay que saber cómo: antes, sin método, el cobro
            // se perdía en silencio y la extensión quedaba gratis.
            'metodo_pago'     => [
                'nullable', 'string', 'in:efectivo,yape_plin,pos',
                Rule::requiredIf(fn () => (float) $request->monto_adicional > 0 && ! $request->boolean('paga_despues')),
            ],
            'tipo_llegada'    => 'nullable|string|in:walkin,booking',
        ], [
            'dias.required_without_all'  => 'Indica cuántos días u horas vas a añadir.',
            'horas.required_without_all' => 'Indica cuántos días u horas vas a añadir.',
            'metodo_pago.required'       => 'Elige cómo paga la renovación, o marca «Lo paga después».',
        ]);

        $prevCheckout = substr($estancia->getRawOriginal('checkout_fecha'), 0, 10) . ' ' . $estancia->getRawOriginal('checkout_hora');
        $checkout = Carbon::parse($prevCheckout);

        if ($request->filled('dias')) {
            $checkout->addDays((int) $request->dias);
        }
        if ($request->filled('horas')) {
            $checkout->addHours((int) $request->horas);
        }

        /* noches tiene que seguir a la salida real: la disponibilidad y los
           reportes de ocupación se calculan con ella, y si se queda corta la
           habitación aparece libre en noches que están vendidas. */
        $checkinFecha = Carbon::parse(substr($estancia->getRawOriginal('checkin_fecha'), 0, 10))->startOfDay();
        $nochesReales = max(1, (int) $checkinFecha->diffInDays($checkout->copy()->startOfDay()));

        $updateData = [
            'checkout_fecha' => $checkout->toDateString(),
            'checkout_hora'  => $checkout->format('H:i'),
            'noches'         => $estancia->tipo_llegada === 'horas' ? $estancia->noches : $nochesReales,
        ];
        if ($request->filled('tipo_llegada')) {
            $updateData['tipo_llegada'] = $request->tipo_llegada;
        }
        $estancia->update($updateData);

        $montoRenovacion = (float) ($request->monto_adicional ?? 0);
        $pagaDespues     = $request->boolean('paga_despues');

        $pago = null;
        if ($montoRenovacion > 0 && ! $pagaDespues && $request->metodo_pago) {
            $pago = Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => Auth::id(),
                'metodo_pago'      => $request->metodo_pago,
                'monto'            => $montoRenovacion,
            ]);
            $estancia->recalcularTotalPagado();
        }

        $nombreCliente = $estancia->cliente?->nombre ?? 'desconocido';
        $numHab = $estancia->habitacion?->numero ?? $estancia->habitacion_id;
        $tipoLabels = ['walkin' => 'Noche', 'taxi' => 'Taxi', 'horas' => 'Horas', 'booking' => 'Booking'];
        $tipoLabel  = $tipoLabels[$estancia->tipo_llegada] ?? $estancia->tipo_llegada;
        // Guardamos checkout previo en el detalle para permitir revertir al eliminar
        $detalle = $nombreCliente . ' — hab. ' . $numHab . ' · ' . $tipoLabel
            . ' · prev:' . Carbon::parse($prevCheckout)->format('Y-m-d H:i')
            . ' · hasta ' . $checkout->format('d/m/Y H:i');

        /* Resguardo además de la validación de arriba: si por cualquier otro
           camino (API, tinker, un cambio futuro) se llama a renovar() sin que
           la salida realmente se mueva, no debe contarse como una renovación
           real en los contadores de "hoy" ni en el reporte de check-ins.
           Queda igual en el historial, pero con una acción que nadie suma. */
        $huboCambio = ! $checkout->eq(Carbon::parse($prevCheckout));
        if ($pagaDespues && $montoRenovacion > 0) {
            $detalle .= ' · a pagar después';
        }
        $registro = Historial::log($huboCambio ? 'renovacion' : 'renovacion_sin_cambio', $detalle, 'Estancia', $estancia->id);

        // Lo que vale la extensión entra a la cuenta, se pague ahora o no.
        if ($montoRenovacion > 0 && $estancia->tieneCuenta()) {
            $estancia->cargar($montoRenovacion, CargoEstancia::RENOVACION,
                'Hasta ' . $checkout->format('d/m/Y H:i') . ($pagaDespues ? ' · a pagar después' : ''),
                $registro->id);
        }

        $aviso = $pagaDespues && $montoRenovacion > 0
            ? ' Quedan S/ ' . number_format($montoRenovacion, 2) . ' pendientes de cobro.'
            : '';

        return back()->with('success', "Renovación aplicada. Nueva salida: {$checkout->format('d/m/Y H:i')}." . $aviso);
    }

    public function editarRenovacion(Request $request, Historial $historial)
    {
        $request->validate([
            'checkout_fecha' => 'required|date',
            'checkout_hora'  => 'required',
            'monto'          => 'nullable|numeric|min:0',
            'metodo_pago'    => 'nullable|string|in:efectivo,yape_plin,pos',
        ]);

        $estancia = Estancia::findOrFail($historial->entidad_id);

        $estancia->update([
            'checkout_fecha' => $request->checkout_fecha,
            'checkout_hora'  => $request->checkout_hora,
        ]);

        // Actualizar o crear pago asociado
        if ($request->monto !== null && $request->monto !== '') {
            $pago = Pago::where('estancia_id', $estancia->id)
                ->whereBetween('created_at', [
                    $historial->created_at->copy()->subMinutes(2),
                    $historial->created_at->copy()->addMinutes(2),
                ])->first();

            // El precio de la renovación cambia con el monto editado.
            $cargoPrevio = $this->cargoDeRenovacion($estancia, $historial, $pago);
            if ($cargoPrevio !== null) {
                $delta = round((float) $request->monto - $cargoPrevio, 2);
                if (abs($delta) >= 0.01) {
                    $estancia->cargar($delta, CargoEstancia::AJUSTE, 'Renovación editada', $historial->id);
                }
            }
            // Renovación que quedó a pagar después: editar el precio no es cobrarla.
            $quedoPendiente = ! $pago && $cargoPrevio !== null && $cargoPrevio > 0;

            if ($pago) {
                $pago->monto       = $request->monto;
                if ($request->filled('metodo_pago')) {
                    $pago->metodo_pago = $request->metodo_pago;
                }
                $pago->save();
            } elseif ((float) $request->monto > 0 && ! $quedoPendiente) {
                // Crear pago con created_at del historial para que la búsqueda ±2min lo encuentre
                $nuevoPago = new Pago();
                $nuevoPago->estancia_id      = $estancia->id;
                $nuevoPago->recepcionista_id = Auth::id();
                $nuevoPago->metodo_pago      = $request->metodo_pago ?? 'efectivo';
                $nuevoPago->monto            = $request->monto;
                $nuevoPago->created_at       = $historial->created_at;
                $nuevoPago->save();
            }
            $estancia->recalcularTotalPagado();
        }

        // Actualizar detalle del historial con la nueva fecha
        $nuevaFecha = Carbon::parse($request->checkout_fecha . ' ' . $request->checkout_hora);
        $historial->update([
            'detalle' => preg_replace('/· hasta .+$/', '· hasta ' . $nuevaFecha->format('d/m/Y H:i'), $historial->detalle),
        ]);

        Historial::log('renovacion_editada',
            ($estancia->cliente?->nombre ?? 'desconocido') . ' — hab. ' . ($estancia->habitacion?->numero ?? '?')
            . ' · nueva salida ' . $nuevaFecha->format('d/m/Y H:i'),
            'Estancia', $estancia->id
        );

        return back()->with('success', 'Renovación actualizada.');
    }

    public function eliminarRenovacion(Historial $historial)
    {
        $estancia = Estancia::findOrFail($historial->entidad_id);

        // Revertir checkout al estado previo (guardado en detalle como prev:YYYY-MM-DD HH:MM)
        if (preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $historial->detalle, $m)) {
            $prev = Carbon::parse($m[1]);
            $estancia->update([
                'checkout_fecha' => $prev->toDateString(),
                'checkout_hora'  => $prev->format('H:i'),
            ]);
        }

        // Eliminar el pago creado en esta renovación (dentro de ±2 min del historial)
        $pago = Pago::where('estancia_id', $estancia->id)
            ->whereBetween('created_at', [
                $historial->created_at->copy()->subMinutes(2),
                $historial->created_at->copy()->addMinutes(2),
            ])->first();

        // Se quita de la cuenta lo que valía la renovación (con un cargo
        // negativo: la cuenta no se borra, se corrige).
        $cargoPrevio = $this->cargoDeRenovacion($estancia, $historial, $pago);
        if ($cargoPrevio !== null && abs($cargoPrevio) >= 0.01) {
            $estancia->cargar(-$cargoPrevio, CargoEstancia::AJUSTE, 'Renovación eliminada', $historial->id);
        }

        if ($pago) {
            $pago->delete();
            $estancia->recalcularTotalPagado();
        }

        $desc = ($estancia->cliente?->nombre ?? 'desconocido') . ' — hab. ' . ($estancia->habitacion?->numero ?? '?');
        $historial->delete();

        Historial::log('renovacion_eliminada', $desc, 'Estancia', $estancia->id);

        return back()->with('success', 'Renovación eliminada y salida revertida.');
    }

    /**
     * Lo que vale hoy en la cuenta una renovación del historial. Las nuevas
     * tienen sus cargos enlazados. Las anteriores a la cuenta quedaron
     * dentro del cargo inicial (su pago contaba como precio): se separan una
     * vez —se saca del inicial y se pone como cargo propio— para que editarla
     * o eliminarla mueva solo lo suyo. Null si la estancia no tiene cuenta.
     */
    private function cargoDeRenovacion(Estancia $estancia, Historial $historial, ?Pago $pago): ?float
    {
        if (! $estancia->tieneCuenta()) {
            return null;
        }
        $enlazados = $estancia->cargos()->where('historial_id', $historial->id);
        if (! $enlazados->exists()) {
            $monto = (float) ($pago?->monto ?? 0);
            if ($monto <= 0) {
                return 0.0;
            }
            $estancia->cargar(-$monto, CargoEstancia::AJUSTE, 'Renovación anterior separada del cargo inicial');
            $estancia->cargar($monto, CargoEstancia::RENOVACION, 'Renovación anterior a la cuenta', $historial->id);
        }

        return (float) $estancia->cargos()->where('historial_id', $historial->id)->sum('monto');
    }

    public function agregarPago(Request $request, Estancia $estancia)
    {
        $request->validate([
            'metodo_pago'      => 'required|string|in:efectivo,yape_plin,pos',
            'monto'            => 'required|numeric|min:0.01',
            'recepcionista_id' => 'nullable|exists:usuarios,id',
        ]);

        $esAdmin = Auth::user()->rol === 'admin';
        $recepId = $esAdmin && $request->filled('recepcionista_id')
            ? $request->recepcionista_id
            : Auth::id();

        $pago = Pago::create([
            'estancia_id'      => $estancia->id,
            'recepcionista_id' => $recepId,
            'metodo_pago'      => $request->metodo_pago,
            'monto'            => $request->monto,
        ]);

        $estancia->recalcularTotalPagado();

        Historial::log(
            'pago_agregado',
            ($estancia->cliente?->nombre ?? 'Estancia #' . $estancia->id) . ' — ' .
            str_replace('_', ' ', $request->metodo_pago) . ' S/. ' . number_format($request->monto, 2),
            'Estancia',
            $estancia->id
        );

        return back()->with('success', 'Pago registrado.');
    }

    public function eliminarPago(Request $request, Estancia $estancia, int $pago)
    {
        /* Sin el scope de caja: los pagos que reproducen dinero cobrado antes
           también se muestran en la cuenta del huésped, así que el enlace
           existe y tiene que llegar al aviso de abajo en vez de dar un 404. */
        $pago = Pago::withoutGlobalScope(Pago::SCOPE_CAJA)->findOrFail($pago);

        abort_unless((int)$pago->estancia_id === $estancia->id, 404);

        /* Un pago que reproduce dinero cobrado antes (adelanto de reserva o
           noche guardada) no se borra desde aquí: su registro de origen
           quedaría apuntando a un pago que ya no existe y el crédito se daría
           por consumido sin estar acreditado. Se deshace en su propia sección. */
        if (! $pago->entraEnCaja()) {
            return back()->withErrors([
                'motivo' => $pago->esNocheGuardada()
                    ? 'Ese cobro viene de una noche guardada. Deshazlo desde «Noches guardadas», no desde aquí.'
                    : 'Ese cobro viene de un adelanto de reserva. Deshazlo desde la reserva, no desde aquí.',
            ]);
        }

        // Borrar un cobro mueve dinero: sin motivo no se hace.
        $data = $request->validate(
            ['motivo' => 'required|string|min:5|max:200'],
            ['motivo.required' => 'Indica por qué se elimina el pago.']
        );

        $desc = str_replace('_', ' ', $pago->metodo_pago) . ' S/. ' . number_format($pago->monto, 2)
            . ' · motivo: ' . $data['motivo'];
        $pago->delete();
        $estancia->recalcularTotalPagado();

        Historial::log('pago_eliminado', $desc, 'Estancia', $estancia->id);

        return back()->with('success', 'Pago eliminado y registrado en el historial.');
    }

    /**
     * Corregir un pago mal registrado (monto o método) sin borrarlo. Antes
     * la única salida era eliminarlo y volver a cargarlo, y si se olvidaba
     * cargar el bueno quedaba una deuda falsa (407, 01/11: se borró el pago
     * de S/ 380 y la estancia quedó "debe 380"). Con "ajustar el precio" la
     * estadía pasa a valer lo mismo que se corrigió, así no aparece deuda.
     */
    public function corregirPago(Request $request, Estancia $estancia, int $pago)
    {
        $pago = Pago::withoutGlobalScope(Pago::SCOPE_CAJA)->findOrFail($pago);
        abort_unless((int) $pago->estancia_id === $estancia->id, 404);

        if (! $pago->entraEnCaja()) {
            return back()->withErrors(['motivo' => 'Ese cobro viene de un adelanto de reserva o de una noche guardada: se corrige en su sección.']);
        }

        $data = $request->validate([
            'monto'          => 'required|numeric|min:0.01',
            'metodo_pago'    => 'required|in:efectivo,yape_plin,pos',
            'motivo'         => 'required|string|min:5|max:200',
            'ajustar_precio' => 'nullable|boolean',
        ], [
            'motivo.required' => 'Indica por qué se corrige el pago.',
        ]);

        $antes = str_replace('_', ' ', $pago->metodo_pago) . ' S/ ' . number_format($pago->monto, 2);
        $delta = round((float) $data['monto'] - (float) $pago->monto, 2);

        DB::transaction(function () use ($estancia, $pago, $data, $delta, $request) {
            $pago->update(['monto' => $data['monto'], 'metodo_pago' => $data['metodo_pago']]);
            $estancia->recalcularTotalPagado();

            if ($request->boolean('ajustar_precio') && abs($delta) >= 0.01 && $estancia->tieneCuenta()) {
                $estancia->cargar($delta, CargoEstancia::AJUSTE, 'Corrección del pago #' . $pago->id . ' (el precio era el monto corregido)');
            }
        });

        $despues = str_replace('_', ' ', $data['metodo_pago']) . ' S/ ' . number_format((float) $data['monto'], 2);
        Historial::log('pago_corregido',
            ($estancia->cliente?->nombre ?? 'Estancia #' . $estancia->id) . ' — hab. ' . ($estancia->habitacion?->numero ?? '?')
            . ' · ' . $antes . ' → ' . $despues . ' · motivo: ' . $data['motivo'],
            'Estancia', $estancia->id);

        $saldo = $estancia->fresh()->saldo();

        return back()->with('success', 'Pago corregido: ' . $antes . ' → ' . $despues . '.'
            . ($saldo !== null && abs($saldo) >= 0.01
                ? ($saldo > 0 ? ' Ahora debe S/ ' . number_format($saldo, 2) . '.' : ' El hotel debe S/ ' . number_format(-$saldo, 2) . '.')
                : ' La cuenta queda saldada.'));
    }

    public function checkinsAcceso(Request $request)
    {
        if ($request->isMethod('post')) {
            $admin = Usuario::where('email', 'admin@example.com')->first();
            if ($admin && Hash::check($request->password, $admin->password)) {
                session(['checkins_autorizado' => true]);
                return redirect($request->intended ?: route('estancias.reporteCheckins'));
            }
            return back()->withErrors(['password' => 'Contraseña incorrecta.']);
        }
        return view('estancias.checkins-acceso', ['intended' => $request->intended]);
    }

    public function reporteCheckins(Request $request)
    {
        if (!session('checkins_autorizado') && Auth::user()->rol !== 'admin') {
            return redirect()->route('estancias.checkinsAcceso', ['intended' => $request->fullUrl()]);
        }

        $hoyNegocio = now()->hour < 7 ? today()->subDay() : today();
        $desde = $request->filled('desde')
            ? Carbon::parse($request->desde)
            : $hoyNegocio->copy()->subDays(29);
        $hasta = $request->filled('hasta')
            ? Carbon::parse($request->hasta)
            : $hoyNegocio->copy();

        // El día hotelero va de 07:00 a 07:00 del día siguiente
        $ventanaDesde = $desde->copy()->setTime(7, 0, 0);
        $ventanaHasta = $hasta->copy()->addDay()->setTime(7, 0, 0);

        $checkins = Estancia::where('empresa_id', Auth::user()->empresa_id)
            ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
            ->get();

        // Renovaciones del mismo rango (solo conteo, el cobrado viene de pagos reales)
        $historialesRenov = Historial::where('empresa_id', Auth::user()->empresa_id)
            ->where('accion', 'renovacion')
            ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
            ->get();

        $renovContPorDia = $historialesRenov->groupBy(function ($h) {
            $c = $h->created_at;
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        })->map(fn($grupo) => $grupo->count());

        // Pagos reales del período. Incluimos estancias con checkin en el período
        // Y estancias que renovaron en el período (aunque su checkin fuera antes).
        $estanciaIdsPeriodo = $checkins->pluck('id')->toArray();
        $estanciaIdsRenov   = $historialesRenov->pluck('entidad_id')->map(fn($id) => (int)$id)->unique()->toArray();
        $todosEstanciaIds   = array_unique(array_merge($estanciaIdsPeriodo, $estanciaIdsRenov));

        /* Sin el scope de caja: aquí hacen falta TODOS los pagos de la cuenta
           del huésped, incluidos los que reproducen un adelanto de reserva o
           una noche guardada. Las columnas por tipo muestran lo que costó la
           estadía; el ingreso bruto se calcula aparte, solo con los pagos que
           sí movieron caja ese día (ver $entraEnCaja más abajo). */
        $todosLosPagos = $todosEstanciaIds
            ? Pago::withoutGlobalScope(Pago::SCOPE_CAJA)
                ->whereIn('estancia_id', $todosEstanciaIds)
                ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
                ->get()
            : collect();

        // Dinero que de verdad entró en el período: sin las reproducciones.
        $pagosDeCaja = $todosLosPagos->filter(fn ($p) => $p->entraEnCaja());

        // Abonos de reservas del período
        $todosAbonosPeriodo = AbonoReserva::whereHas('reserva', fn($q) => $q->where('empresa_id', Auth::user()->empresa_id))
            ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
            ->get();

        /* Reservas HECHAS en el período (por la hora en que se registraron),
           con lo que valen, lo que ya abonaron y lo que falta cobrar. Las que
           entran solas del calendario de Booking no traen dinero y no cuentan;
           las canceladas tampoco. */
        $reservasNuevas = \App\Models\Reserva::with('abonos')
            ->where('empresa_id', Auth::user()->empresa_id)
            ->whereNull('ical_uid')
            ->where('estado', '!=', 'cancelada')
            ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
            ->get();
        $resumenReservas = fn ($rs) => [
            'reservas_nuevas'     => $rs->count(),
            'reservas_valor'      => (float) $rs->sum(fn ($r) => (float) $r->total + (float) ($r->early_checkin_cobro ?? 0)),
            'reservas_abonado'    => (float) $rs->sum(fn ($r) => $r->total_abonado),
            'reservas_por_cobrar' => (float) $rs->sum(fn ($r) => $r->por_pagar),
        ];
        $reservasNuevasPorDia = $reservasNuevas->groupBy(function ($r) {
            $c = $r->created_at;
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        });

        // Marcar pagos de renovación (±2min respecto al historial) para separar montos por tipo
        $renovWindows = $historialesRenov->map(fn($h) => [
            'eid'   => (int) $h->entidad_id,
            'desde' => $h->created_at->copy()->subMinutes(2)->timestamp,
            'hasta' => $h->created_at->copy()->addMinutes(2)->timestamp,
        ]);

        $estanciaTipo = $checkins->pluck('tipo_llegada', 'id');

        $todosLosPagos->each(function ($p) use ($renovWindows) {
            $eid = (int) $p->estancia_id;
            $ts  = $p->created_at->timestamp;
            $p->es_renov = $renovWindows->contains(fn($w) => $w['eid'] === $eid && $ts >= $w['desde'] && $ts <= $w['hasta']);
        });

        $pagosPorDia = $todosLosPagos->groupBy(function ($p) {
            $c = $p->created_at;
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        });

        $abonosPorDia = $todosAbonosPeriodo->groupBy(function ($a) {
            $c = $a->created_at;
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        });

        // Gastos del período (para ingreso neto)
        $gastosPeriodo = Gasto::where('empresa_id', Auth::user()->empresa_id)
            ->whereBetween('created_at', [$ventanaDesde, $ventanaHasta])
            ->get();

        $gastosPorDia = $gastosPeriodo->groupBy(function ($g) {
            $c = $g->created_at;
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        });

        // Todos los días únicos (checkins + renovaciones + abonos reservas)
        $todasFechas = $checkins->toBase()
            ->map(fn($e) => (function($c) { return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString(); })(Carbon::parse($e->created_at)))
            ->merge($renovContPorDia->keys())
            ->merge($abonosPorDia->keys())
            ->merge($reservasNuevasPorDia->keys())
            ->unique()
            ->sort()
            ->reverse()
            ->values();

        $checkinsPorDia = $checkins->groupBy(function ($e) {
            $c = Carbon::parse($e->created_at);
            return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
        });

        /* Por tipo se muestra lo que ENTRÓ EN CAJA con esos check-ins, para que
           los chips sumen exactamente el ingreso bruto. Lo que el huésped ya
           había pagado antes (adelanto de reserva, noche guardada) se
           reproduce en la estancia pero no es dinero del día: va aparte como
           «previo», y figura en el bruto del día en que se cobró. */
        $montoTipo = function ($pagosDia, $tipo, $estanciaTipo) {
            return $pagosDia->filter(fn($p) => !$p->es_renov && $p->entraEnCaja() && $estanciaTipo->get($p->estancia_id) === $tipo)->sum('monto');
        };
        $montoPrevio = function ($pagosDia, $tipo, $estanciaTipo) {
            return $pagosDia->filter(fn($p) => !$p->es_renov && !$p->entraEnCaja() && $estanciaTipo->get($p->estancia_id) === $tipo)->sum('monto');
        };

        $porDia = $todasFechas->map(function ($fecha) use ($checkinsPorDia, $renovContPorDia, $pagosPorDia, $gastosPorDia, $abonosPorDia, $estanciaTipo, $montoTipo, $montoPrevio, $reservasNuevasPorDia, $resumenReservas) {
            $pagosDia   = $pagosPorDia->get($fecha, collect());
            $abonosDia  = $abonosPorDia->get($fecha, collect());
            // El bruto es caja del día: los adelantos ya se contaron el día que
            // se cobraron, así que su reproducción en la estancia no suma aquí.
            $pagosCaja  = $pagosDia->filter(fn ($p) => $p->entraEnCaja());
            $bruto      = $pagosCaja->sum('monto') + $abonosDia->sum('monto');
            $gastos     = $gastosPorDia->get($fecha, collect())->sum('monto');
            return [
                'fecha'          => $fecha,
                'total'          => $checkinsPorDia->get($fecha, collect())->count(),
                'walkin'         => $checkinsPorDia->get($fecha, collect())->where('tipo_llegada', 'walkin')->count(),
                'walkin_bruto'   => $montoTipo($pagosDia, 'walkin', $estanciaTipo),
                'walkin_previo'  => $montoPrevio($pagosDia, 'walkin', $estanciaTipo),
                'booking'        => $checkinsPorDia->get($fecha, collect())->where('tipo_llegada', 'booking')->count(),
                'booking_bruto'  => $montoTipo($pagosDia, 'booking', $estanciaTipo),
                'booking_previo' => $montoPrevio($pagosDia, 'booking', $estanciaTipo),
                'taxi'           => $checkinsPorDia->get($fecha, collect())->where('tipo_llegada', 'taxi')->count(),
                'taxi_bruto'     => $montoTipo($pagosDia, 'taxi', $estanciaTipo),
                'taxi_previo'    => $montoPrevio($pagosDia, 'taxi', $estanciaTipo),
                'horas'          => $checkinsPorDia->get($fecha, collect())->where('tipo_llegada', 'horas')->count(),
                'horas_bruto'    => $montoTipo($pagosDia, 'horas', $estanciaTipo),
                'horas_previo'   => $montoPrevio($pagosDia, 'horas', $estanciaTipo),
                'renovaciones'   => $renovContPorDia->get($fecha, 0),
                'renov_bruto'    => $pagosCaja->filter(fn($p) => $p->es_renov)->sum('monto'),
                'reservas'       => $abonosDia->count(),
                'reservas_bruto' => $abonosDia->sum('monto'),
                'bruto'          => $bruto,
                'gastos'         => $gastos,
                'neto'           => $bruto - $gastos,
            ] + $resumenReservas($reservasNuevasPorDia->get($fecha, collect()));
        })->values();

        $brutoPeriodo       = $pagosDeCaja->sum('monto') + $todosAbonosPeriodo->sum('monto');
        $gastosPeriodoTotal = $gastosPeriodo->sum('monto');
        $totales = [
            'total'          => $checkins->count(),
            'walkin'         => $checkins->where('tipo_llegada', 'walkin')->count(),
            'walkin_bruto'   => $montoTipo($todosLosPagos, 'walkin', $estanciaTipo),
            'walkin_previo'  => $montoPrevio($todosLosPagos, 'walkin', $estanciaTipo),
            'booking'        => $checkins->where('tipo_llegada', 'booking')->count(),
            'booking_bruto'  => $montoTipo($todosLosPagos, 'booking', $estanciaTipo),
            'booking_previo' => $montoPrevio($todosLosPagos, 'booking', $estanciaTipo),
            'taxi'           => $checkins->where('tipo_llegada', 'taxi')->count(),
            'taxi_bruto'     => $montoTipo($todosLosPagos, 'taxi', $estanciaTipo),
            'taxi_previo'    => $montoPrevio($todosLosPagos, 'taxi', $estanciaTipo),
            'horas'          => $checkins->where('tipo_llegada', 'horas')->count(),
            'horas_bruto'    => $montoTipo($todosLosPagos, 'horas', $estanciaTipo),
            'horas_previo'   => $montoPrevio($todosLosPagos, 'horas', $estanciaTipo),
            'renovaciones'   => $historialesRenov->count(),
            'renov_bruto'    => $pagosDeCaja->filter(fn($p) => $p->es_renov)->sum('monto'),
            'reservas'       => $todosAbonosPeriodo->count(),
            'reservas_bruto' => $todosAbonosPeriodo->sum('monto'),
            'bruto'          => $brutoPeriodo,
            'gastos'         => $gastosPeriodoTotal,
            'neto'           => $brutoPeriodo - $gastosPeriodoTotal,
        ] + $resumenReservas($reservasNuevas);

        // Dates that have at least one closed turno (to show the financial summary link)
        $diasConResumen = Turno::where('estado', 'cerrado')
            ->whereBetween('inicio_turno', [$ventanaDesde, $ventanaHasta])
            ->get()
            ->map(fn($t) => Carbon::parse($t->inicio_turno)->toDateString())
            ->unique()
            ->values()
            ->toArray();

        $diaHoteleroActivo = $hoyNegocio->toDateString();

        return view('estancias.reporte-checkins', compact('porDia', 'totales', 'desde', 'hasta', 'diasConResumen', 'diaHoteleroActivo'));
    }

    public function detalleCheckinsDia($fecha)
    {
        if (!session('checkins_autorizado') && Auth::user()->rol !== 'admin') {
            return redirect()->route('estancias.checkinsAcceso');
        }

        $dia = Carbon::parse($fecha);
        // Día hotelero: 07:00 del día solicitado a 07:00 del día siguiente
        $desde = $dia->copy()->setTime(7, 0, 0);
        $hasta = $dia->copy()->addDay()->setTime(7, 0, 0);

        $checkins = Estancia::with(['cliente', 'habitacion', 'recepcionista', 'recepcionistaCheckout', 'pagos.recepcionista'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderByRaw('CASE WHEN HOUR(checkin_hora) < 7 THEN 1 ELSE 0 END')
            ->orderBy('checkin_hora')
            ->get();

        // Renovaciones del mismo día hotelero
        $renovaciones = Historial::with('usuario')
            ->where('empresa_id', Auth::user()->empresa_id)
            ->where('accion', 'renovacion')
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get()
            ->map(function ($h) {
                $estancia = Estancia::with(['cliente', 'habitacion'])->find($h->entidad_id);
                $pago = $estancia ? Pago::where('estancia_id', $estancia->id)
                    ->whereBetween('created_at', [
                        $h->created_at->copy()->subMinutes(2),
                        $h->created_at->copy()->addMinutes(2),
                    ])->first() : null;
                return compact('h', 'estancia', 'pago');
            });

        // Reservas hechas ese día y abonos cobrados ese día (de cualquier reserva).
        $reservasDia = \App\Models\Reserva::with(['abonos', 'atendidoPor'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->whereNull('ical_uid')
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();
        $abonosDia = AbonoReserva::with(['reserva', 'usuario'])
            ->whereHas('reserva', fn ($q) => $q->where('empresa_id', Auth::user()->empresa_id))
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();

        // Resumen final: todo el dinero del día hotelero hasta ahora (o hasta su cierre si ya pasó).
        $corte   = now()->lt($hasta) ? now() : $hasta->copy();
        $enCurso = now()->between($desde, $hasta);
        $md      = app(\App\Services\MovimientosDinero::class);
        $resumenDinero = $md->conSaldo($md->entre($desde, $corte));

        return view('estancias.detalle-checkins-dia', compact('checkins', 'dia', 'renovaciones', 'reservasDia', 'abonosDia', 'resumenDinero', 'corte', 'enCurso'));
    }

    public function grafico()
    {
        $habitaciones = \App\Models\Habitacion::all();
        $estancias = \App\Models\Estancia::all(); // <-- E mayúscula

        $data = [];

        foreach ($habitaciones as $hab) {
            $habitacionReservas = $estancias->where('habitacion_id', $hab->id);
            foreach ($habitacionReservas as $res) {
                $data[] = [
                    'habitacion' => $hab->numero,
                    'checkin' => $res->checkin_fecha,
                    'checkout' => $res->checkout_fecha,
                ];
            }
        }

        return view('estancias.grafico', compact('data'));
    }

    public function tiempoAdicional(Request $request, Estancia $estancia)
    {
        if ($estancia->empresa_id !== Auth::user()->empresa_id) {
            abort(403);
        }

        $request->validate([
            'horas'      => 'required|integer|min:1|max:24',
            'metodo_pago' => 'required|in:efectivo,yape_plin,pos',
        ]);

        $horas      = (int) $request->horas;
        $precioHora = 10.0;
        $monto      = $horas * $precioHora;

        DB::transaction(function () use ($estancia, $horas, $monto, $request) {
            if ($monto > 0) {
                Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $request->metodo_pago,
                    'monto'            => $monto,
                    'tipo'             => 'tiempo_adicional',
                ]);
                $estancia->recalcularTotalPagado();
                if ($estancia->tieneCuenta()) {
                    $estancia->cargar($monto, CargoEstancia::EXTRA, "Tiempo adicional {$horas} h");
                }
            }

            // Desplazar checkout_hora (y checkout_fecha si cruza medianoche)
            $checkoutDt = Carbon::parse(
                substr($estancia->checkout_fecha, 0, 10) . ' ' . ($estancia->checkout_hora ?? '12:00'),
                'America/Lima'
            );
            $checkoutDt->addHours($horas);

            $estancia->checkout_hora  = $checkoutDt->format('H:i');
            $estancia->checkout_fecha = $checkoutDt->toDateString();
            $estancia->save();
        });

        return back()->with('success', "Tiempo adicional registrado: {$horas}h · S/. " . number_format($monto, 2));
    }

    public function anadirHoras(Request $request, Estancia $estancia)
    {
        abort_if($estancia->empresa_id !== Auth::user()->empresa_id, 403);
        abort_if($estancia->tipo_llegada !== 'horas', 422);

        $request->validate([
            'horas'       => 'required|integer|min:1|max:24',
            'metodo_pago' => 'required|in:efectivo,yape_plin,pos',
        ]);

        $horas      = (int) $request->horas;
        $precioHora = 10.0;
        $monto      = $horas * $precioHora;

        DB::transaction(function () use ($estancia, $horas, $monto, $request) {
            Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => Auth::id(),
                'metodo_pago'      => $request->metodo_pago,
                'monto'            => $monto,
                'tipo'             => 'horas_adicionales',
            ]);
            $estancia->recalcularTotalPagado();
            if ($estancia->tieneCuenta()) {
                $estancia->cargar($monto, CargoEstancia::EXTRA, "{$horas} hora(s) adicional(es)");
            }

            $checkoutDt = Carbon::parse(
                substr($estancia->checkout_fecha, 0, 10) . ' ' . ($estancia->checkout_hora ?? '00:00'),
                'America/Lima'
            )->addHours($horas);

            $estancia->checkout_hora  = $checkoutDt->format('H:i');
            $estancia->checkout_fecha = $checkoutDt->toDateString();
            $estancia->save();
        });

        return back()->with('success', "+{$horas}h registradas · S/. " . number_format($monto, 2) . ' cobrados');
    }

    public function detalle(Estancia $estancia)
    {
        abort_if($estancia->empresa_id !== Auth::user()->empresa_id, 403);

        $estancia->load(['cliente', 'habitacion', 'recepcionista', 'recepcionistaCheckout', 'taxista', 'pagos.recepcionista']);

        $historial = Historial::with('usuario')
            ->where('entidad', 'Estancia')
            ->where('entidad_id', $estancia->id)
            ->orderBy('created_at')
            ->get();

        $renovHistorial = $historial->where('accion', 'renovacion')->values();
        $renovWindows   = $renovHistorial->map(fn($h) => [
            'h'     => $h,
            'desde' => $h->created_at->copy()->subMinutes(2)->timestamp,
            'hasta' => $h->created_at->copy()->addMinutes(2)->timestamp,
        ]);

        $pagos = $estancia->pagos->map(function ($p) use ($renovWindows) {
            $ts = $p->created_at->timestamp;
            $p->es_renov = $renovWindows->contains(fn($w) => $ts >= $w['desde'] && $ts <= $w['hasta']);
            return $p;
        });

        // Find global first pago id for this estancia
        $primerPagoId = Pago::where('estancia_id', $estancia->id)->min('id');

        $tipoRowLabels = [
            'noche_completa'    => '+1 noche',
            'horas_adicionales' => 'Horas+',
            'tiempo_adicional'  => 'Late CO',
            'cobro_deuda'       => 'Deuda',
            'pago_taxista'      => 'Taxista',
        ];

        $filas = $pagos->map(function ($pago) use ($primerPagoId, $renovWindows, $estancia, $tipoRowLabels) {
            $esPrimero = $pago->id == $primerPagoId && is_null($pago->tipo);
            $esRenov   = $pago->es_renov;

            $noches   = '—';
            $checkout = trim(optional($estancia->checkout_fecha)->format('d/m') . ' ' . substr($estancia->checkout_hora ?? '', 0, 5));

            if ($esPrimero) {
                $noches = $estancia->noches ?? '—';
                // Show the checkout at the time of check-in (= prev: of first renovation, if any)
                $primeraRenov = $renovWindows->sortBy('desde')->first();
                if ($primeraRenov) {
                    preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $primeraRenov['h']->detalle ?? '', $mp0);
                    if (isset($mp0[1])) {
                        $prevCO   = Carbon::parse($mp0[1]);
                        $checkout = $prevCO->format('d/m') . ' ' . $prevCO->format('H:i');
                    }
                }
            } elseif ($esRenov) {
                $ts = $pago->created_at->timestamp;
                $entry = $renovWindows->first(fn($w) => $ts >= $w['desde'] && $ts <= $w['hasta']);
                if ($entry) {
                    $det = $entry['h']->detalle ?? '';
                    preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $det, $mp);
                    preg_match('/hasta (\d{2}\/\d{2}\/\d{4} \d{2}:\d{2})/', $det, $mh);
                    $prevDate  = isset($mp[1]) ? Carbon::parse($mp[1]) : null;
                    $nuevaDate = isset($mh[1]) ? Carbon::createFromFormat('d/m/Y H:i', $mh[1]) : null;
                    $dias = ($prevDate && $nuevaDate) ? (int) abs($prevDate->diffInDays($nuevaDate)) : 0;
                    $noches   = $dias > 0 ? $dias : 'Renov.';
                    $checkout = isset($mh[1]) ? substr($mh[1], 0, 5) : $checkout;
                } else {
                    $noches = 'Renov.';
                }
            } else {
                $noches = $tipoRowLabels[$pago->tipo] ?? ($pago->tipo ?? '—');
            }

            return [
                'fecha'       => $pago->created_at->format('d/m'),
                'hora'        => $pago->created_at->format('H:i'),
                'noches'      => $noches,
                'habitacion'  => $estancia->habitacion->numero ?? '—',
                'monto'       => number_format($pago->monto, 2),
                'metodo_pago' => $pago->metodo_pago,
                'encargado'   => $pago->recepcionista->nombre ?? '—',
                'checkout'    => $checkout,
                'tipo'        => $pago->tipo,
                'es_primero'  => $esPrimero,
                'es_renov'    => $esRenov,
            ];
        });

        return view('estancias.detalle', compact('estancia', 'historial', 'filas'));
    }

    public function cobrarDeuda(Request $request, Estancia $estancia)
    {
        abort_if($estancia->empresa_id !== Auth::user()->empresa_id, 403);
        abort_if($estancia->tipo_deuda !== 'cliente_debe' || ($estancia->monto_deuda ?? 0) <= 0, 422);

        $request->validate([
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'required|in:efectivo,yape_plin,pos',
        ]);

        $monto = min((float) $request->monto, (float) $estancia->monto_deuda);

        DB::transaction(function () use ($estancia, $monto, $request) {
            Pago::create([
                'estancia_id'      => $estancia->id,
                'recepcionista_id' => Auth::id(),
                'metodo_pago'      => $request->metodo_pago,
                'monto'            => $monto,
                'tipo'             => 'cobro_deuda',
            ]);
            $tieneCuenta = $estancia->tieneCuenta();
            $restante    = round((float) $estancia->monto_deuda - $monto, 2);

            // Con cuenta, el pago ya baja el saldo al recalcular.
            $estancia->recalcularTotalPagado();

            if (! $tieneCuenta) {
                $estancia->monto_deuda = $restante > 0 ? $restante : 0;
                $estancia->tipo_deuda  = $restante > 0 ? 'cliente_debe' : null;
                $estancia->save();
            }
        });

        Historial::log(
            'pago_agregado',
            ($estancia->cliente?->nombre ?? 'Estancia #' . $estancia->id) . ' — cobro deuda ' .
            str_replace('_', ' ', $request->metodo_pago) . ' S/. ' . number_format($monto, 2),
            'Estancia', $estancia->id
        );

        return back()->with('success', 'Deuda cobrada: S/. ' . number_format($monto, 2));
    }

    /** Cuánto falta para completar la primera noche de un huésped por horas. */
    public static function diferenciaNocheCompleta(Estancia $estancia): float
    {
        $pagado = (float) $estancia->pagos()->sum('monto');

        return max(0.0, round((float) config('tarifas.noche_completa') - $pagado, 2));
    }

    public function nocheCompleta(Request $request, Estancia $estancia)
    {
        abort_if($estancia->empresa_id !== Auth::user()->empresa_id, 403);
        abort_if($estancia->tipo_llegada !== 'horas', 422);

        // Completa el precio de la noche: lo pagado por horas ya cuenta.
        $monto = self::diferenciaNocheCompleta($estancia);

        $request->validate([
            'metodo_pago' => [Rule::requiredIf($monto > 0), 'nullable', 'in:efectivo,yape_plin,pos'],
        ], ['metodo_pago.required' => 'Elige cómo paga la diferencia.']);

        DB::transaction(function () use ($estancia, $monto, $request) {
            if ($monto > 0) {
                Pago::create([
                    'estancia_id'      => $estancia->id,
                    'recepcionista_id' => Auth::id(),
                    'metodo_pago'      => $request->metodo_pago,
                    'monto'            => $monto,
                    'tipo'             => 'noche_completa',
                ]);
                $estancia->recalcularTotalPagado();
                if ($estancia->tieneCuenta()) {
                    $estancia->cargar($monto, CargoEstancia::EXTRA, 'Pasa de horas a noche completa');
                }
            }

            $manana = Carbon::today('America/Lima')->addDay();
            $estancia->tipo_llegada   = 'noche_completa';
            $estancia->checkout_fecha = $manana->toDateString();
            $estancia->checkout_hora  = '12:00';
            $estancia->save();
        });

        $cobro = $monto > 0 ? ' · S/. ' . number_format($monto, 2) . ' cobrados' : ' · ya tenía la noche pagada';

        return back()->with('success', 'Convertido a noche completa' . $cobro . '. Check-out: mañana 12:00');
    }

    /** Notas de recepción sobre el huésped (desde la tarjeta de check-out). */
    public function observaciones(Request $request, Estancia $estancia)
    {
        abort_if($estancia->empresa_id !== Auth::user()->empresa_id, 403);

        $data = $request->validate(['observaciones' => 'nullable|string|max:2000']);
        $estancia->update(['observaciones' => trim((string) ($data['observaciones'] ?? '')) ?: null]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'guardado' => now()->format('H:i')]);
        }

        return back()->with('success', 'Observaciones guardadas.');
    }
}
