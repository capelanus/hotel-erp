<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Habitacion;
use App\Models\Estancia;
use App\Models\Historial;
use App\Models\Pago;
use App\Models\Gasto;
use App\Models\Turno;
use App\Models\AbonoReserva;
use App\Models\MigTipoDocumento;
use App\Models\MigNacionalidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClienteController extends Controller
{
    public function index()
    {
        $fechaNegocio = now()->hour < 7 ? today()->subDay() : today();
        $fecha = request('fecha') ? Carbon::parse(request('fecha')) : $fechaNegocio;

        $desdeDia = $fecha->copy()->setTime(7, 0, 0);
        $hastaDia = $fecha->copy()->addDay()->setTime(7, 0, 0);

        $checkinHoy = Estancia::with(['cliente', 'habitacion'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->whereDate('checkin_fecha', $fecha->toDateString())
            ->orderByRaw('CASE WHEN HOUR(checkin_hora) < 7 THEN 1 ELSE 0 END')
            ->orderBy('checkin_hora')
            ->get();

        // Renovaciones del día: registros en historial con accion='renovacion' en la ventana del día de negocio
        $historialRenovaciones = Historial::where('accion', 'renovacion')
            ->where('entidad', 'Estancia')
            ->whereBetween('created_at', [$desdeDia, $hastaDia])
            ->orderBy('created_at')
            ->get();

        $idsRenovados = $historialRenovaciones->pluck('entidad_id')->unique();

        $renovacionesHoy = Estancia::with(['cliente', 'habitacion'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->whereIn('id', $idsRenovados)
            ->get()
            ->keyBy('id');

        // Renovation windows (±2 min from historial created_at) for all estancias
        $renovWindows = $historialRenovaciones->map(fn($h) => [
            'eid'   => (int) $h->entidad_id,
            'desde' => $h->created_at->copy()->subMinutes(2),
            'hasta' => $h->created_at->copy()->addMinutes(2),
        ]);

        $renovacionesOrdenadas = $historialRenovaciones->map(function ($h) use ($renovacionesHoy) {
            $pago = Pago::where('estancia_id', $h->entidad_id)
                ->whereBetween('created_at', [
                    $h->created_at->copy()->subMinutes(2),
                    $h->created_at->copy()->addMinutes(2),
                ])->first();

            return [
                'historial'   => $h,
                'estancia'    => $renovacionesHoy->get($h->entidad_id),
                'renovado_at' => $h->created_at,
                'pago'        => $pago,
            ];
        })
        ->filter(fn($r) => $r['estancia'] !== null)
        ->values();

        // For each checkin estancia, compute the initial (non-renovation) monto
        // so that same-day renovation pagos don't appear added to the check-in row
        $idsCheckins = $checkinHoy->pluck('id');
        $pagosPorEstancia = Pago::whereIn('estancia_id', $idsCheckins)
            ->orderBy('created_at')
            ->get()
            ->groupBy('estancia_id');

        $TIPOS_EXTRA = ['noche_completa', 'horas_adicionales', 'tiempo_adicional', 'cobro_deuda'];

        $montoInicialPorEstancia = $checkinHoy->mapWithKeys(function ($e) use ($pagosPorEstancia, $renovWindows, $TIPOS_EXTRA) {
            $pagos = $pagosPorEstancia->get($e->id, collect());
            $monto = $pagos->filter(function ($p) use ($renovWindows, $e, $TIPOS_EXTRA) {
                if (in_array($p->tipo, $TIPOS_EXTRA)) return false;
                $ts  = $p->created_at->timestamp;
                $eid = (int) $e->id;
                return !$renovWindows->contains(
                    fn($w) => $w['eid'] === $eid && $ts >= $w['desde']->timestamp && $ts <= $w['hasta']->timestamp
                );
            })->sum('monto');
            return [$e->id => (float) $monto];
        });

        // Pre-load all pagos, gastos, and reservation abonos for the hotel day
        $todosPagosDia  = Pago::whereBetween('created_at', [$desdeDia, $hastaDia])->get();

        // Pre-load estancias for pagos de tipo extra (conversiones/horas extra) para mostrarlos en la sección del turno correcto
        $pagosExtraDia = $todosPagosDia->filter(fn($p) => in_array($p->tipo, $TIPOS_EXTRA));
        $estanciasExtra = $pagosExtraDia->isNotEmpty()
            ? Estancia::with(['cliente', 'habitacion'])
                ->whereIn('id', $pagosExtraDia->pluck('estancia_id')->unique()->values()->toArray())
                ->get()
                ->keyBy('id')
            : collect();
        $todosGastosDia = Gasto::where('empresa_id', Auth::user()->empresa_id)
            ->whereBetween('created_at', [$desdeDia, $hastaDia])
            ->with('taxista')
            ->get();
        $todosAbonosDia = AbonoReserva::with('reserva')
            ->whereHas('reserva', fn($q) => $q->where('empresa_id', Auth::user()->empresa_id))
            ->whereBetween('created_at', [$desdeDia, $hastaDia])
            ->get();

        // Turnos that overlap with the hotel day (exclude limpieza and admin — only reception shifts)
        $turnosDia = Turno::with('usuario')
            ->where('inicio_turno', '<', $hastaDia)
            ->where(function ($q) use ($desdeDia) {
                $q->whereNull('fin_turno')->orWhere('fin_turno', '>', $desdeDia);
            })
            ->whereHas('usuario', fn($q) => $q->where('empresa_id', Auth::user()->empresa_id)->whereNotIn('rol', ['limpieza', 'admin']))
            ->orderBy('inicio_turno')
            ->get();

        // Build per-turno sections
        $idsAsignadosCheckin = collect();
        $idsAsignadosRenov   = collect();
        $idsAsignadosAbonos  = collect();

        $seccionesTurnos = $turnosDia->map(function ($turno) use (
            $desdeDia, $hastaDia, $checkinHoy, $renovacionesOrdenadas,
            $todosPagosDia, $todosGastosDia, $todosAbonosDia, &$idsAsignadosCheckin, &$idsAsignadosRenov, &$idsAsignadosAbonos,
            $estanciasExtra, $TIPOS_EXTRA
        ) {
            $desdeEfectiva = Carbon::parse($turno->inicio_turno)->max($desdeDia);
            $hastaEfectiva = ($turno->fin_turno ? Carbon::parse($turno->fin_turno) : now())->min($hastaDia);

            $checkinsTurno = $checkinHoy->filter(fn($e) =>
                $e->recepcionista_id == $turno->usuario_id &&
                $e->created_at->between($desdeEfectiva, $hastaEfectiva)
            )->values();

            $renovsTurno = $renovacionesOrdenadas->filter(fn($r) =>
                $r['historial']->usuario_id == $turno->usuario_id &&
                $r['historial']->created_at->between($desdeEfectiva, $hastaEfectiva)
            )->values();

            $pagosTurno  = $todosPagosDia->filter(fn($p) =>
                $p->recepcionista_id == $turno->usuario_id &&
                $p->created_at->between($desdeEfectiva, $hastaEfectiva)
            );
            $gastosTurno = $todosGastosDia->filter(fn($g) =>
                $g->usuario_id == $turno->usuario_id &&
                $g->created_at->between($desdeEfectiva, $hastaEfectiva)
            )->values();

            $abonosTurno = $todosAbonosDia->filter(fn($a) =>
                $a->usuario_id == $turno->usuario_id &&
                $a->created_at->between($desdeEfectiva, $hastaEfectiva)
            )->values();

            $idsAsignadosCheckin = $idsAsignadosCheckin->merge($checkinsTurno->pluck('id'));
            $idsAsignadosRenov   = $idsAsignadosRenov->merge($renovsTurno->pluck('historial.id'));
            $idsAsignadosAbonos  = $idsAsignadosAbonos->merge($abonosTurno->pluck('id'));

            // Pagos de conversión/extra (noche_completa, horas_adicionales) hechos en este turno
            // pero para estancias cuyo check-in fue en otro turno
            $checkinIdsTurno = $checkinsTurno->pluck('id');
            $pagosAdicionalesTurno = $pagosTurno
                ->filter(fn($p) => in_array($p->tipo, $TIPOS_EXTRA))
                ->filter(fn($p) => !$checkinIdsTurno->contains($p->estancia_id))
                ->map(fn($p) => [
                    'pago'     => $p,
                    'estancia' => $estanciasExtra->get($p->estancia_id),
                ])
                ->values();

            $bruto         = $pagosTurno->sum('monto') + $abonosTurno->sum('monto');
            $gastosTotal   = $gastosTurno->sum('monto');
            $h             = $desdeEfectiva->hour;

            return [
                'turno'        => $turno,
                'label'        => match(true) {
                    $h >= 7 && $h < 13  => 'Mañana',
                    $h >= 13 && $h < 19 => 'Tarde',
                    default             => 'Noche',
                },
                'desde'        => $desdeEfectiva,
                'hasta'        => $hastaEfectiva,
                'checkins'          => $checkinsTurno,
                'renovs'            => $renovsTurno,
                'gastos'            => $gastosTurno,
                'abonosReservas'    => $abonosTurno,
                'pagosAdicionales'  => $pagosAdicionalesTurno,
                'bruto'             => $bruto,
                'gastos_total'      => $gastosTotal,
                'neto'              => $bruto - $gastosTotal,
            ];
        });

        // Drop turno sections with zero activity (handover artifacts, e.g. 5-min overlaps)
        $seccionesTurnos = $seccionesTurnos->filter(
            fn($s) => $s['checkins']->isNotEmpty() || $s['renovs']->isNotEmpty() ||
                      $s['gastos']->isNotEmpty()   || $s['bruto'] > 0 || $s['abonosReservas']->isNotEmpty() ||
                      $s['pagosAdicionales']->isNotEmpty()
        )->values();

        // Check-ins/renovs/abonos not assigned to any turno
        $sinTurnoCheckins = $checkinHoy->whereNotIn('id', $idsAsignadosCheckin->unique())->values();
        $sinTurnoRenovs   = $renovacionesOrdenadas->filter(
            fn($r) => !$idsAsignadosRenov->unique()->contains($r['historial']->id)
        )->values();
        $sinTurnoAbonos   = $todosAbonosDia->whereNotIn('id', $idsAsignadosAbonos->unique())->values();

        // Day totals — include reservation abonos in all figures
        $brutoDia      = $todosPagosDia->sum('monto') + $todosAbonosDia->sum('monto');
        $gastosDia     = $todosGastosDia->sum('monto');
        // Del efectivo del día solo se descuentan los gastos pagados en efectivo.
        $gastosEfectivoDia = $todosGastosDia->filter(fn ($g) => $g->esEfectivo())->sum('monto');
        // Efectivo entregado a administración: baja el efectivo, no es gasto.
        // Cada entrega cuenta en el día del turno en que se hizo.
        $entregasDia = app(\App\Services\MovimientosDinero::class)->entregasDelDia($desdeDia, Auth::user()->empresa_id);
        $entregasDiaTotal = (float) $entregasDia->sum('monto');
        $efectivoDia   = $todosPagosDia->where('metodo_pago', 'efectivo')->sum('monto')
                       + $todosAbonosDia->where('metodo_pago', 'efectivo')->sum('monto');
        $yapeDia       = $todosPagosDia->where('metodo_pago', 'yape_plin')->sum('monto')
                       + $todosAbonosDia->where('metodo_pago', 'yape_plin')->sum('monto')
                       + $todosAbonosDia->where('metodo_pago', 'transferencia')->sum('monto');
        $posDia        = $todosPagosDia->where('metodo_pago', 'pos')->sum('monto')
                       + $todosAbonosDia->where('metodo_pago', 'pos')->sum('monto');

        $esHoy          = $fecha->toDateString() === $fechaNegocio->toDateString();
        // Lo que debería haber en el cajón ahora (solo tiene sentido hoy).
        $cajaAhora      = $esHoy ? app(\App\Services\MovimientosDinero::class)->cajaEnCurso() : null;
        $abonosDiaMonto = $todosAbonosDia->sum('monto');

        // Resumen mensual: mes que contiene $fecha
        $mesActual    = $fecha->copy()->startOfMonth();
        $inicioMes    = $mesActual->copy();
        $finMes       = $mesActual->copy()->endOfMonth();
        $bufferDesde  = $inicioMes->copy()->subDay();
        $bufferHasta  = $finMes->copy()->addDay();

        // Check-ins del mes: count por checkin_fecha, total por pagos de esas estancias
        $estanciasMes = Estancia::where('empresa_id', Auth::user()->empresa_id)
            ->whereBetween('checkin_fecha', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->select('id', 'checkin_fecha')
            ->get();

        $pagosPorEstMes = Pago::whereIn('estancia_id', $estanciasMes->pluck('id'))
            ->selectRaw('estancia_id, SUM(monto) as total')
            ->groupBy('estancia_id')
            ->pluck('total', 'estancia_id');

        $checkinsMes = $estanciasMes
            ->groupBy(fn($e) => Carbon::parse($e->checkin_fecha)->toDateString())
            ->map(fn($group) => (object)[
                'cnt'   => $group->count(),
                'total' => $group->sum(fn($e) => (float)($pagosPorEstMes->get($e->id, 0))),
            ]);

        // Pagos por día hotelero (Lima 07:00→07:00 = UTC 12:00→12:00):
        // DATE(DATE_SUB(created_at, INTERVAL 12 HOUR)) asigna cada pago a su día hotelero correcto.
        // Esto replica exactamente la lógica de $brutoDia en la vista diaria.
        $pagosByBizDay = DB::table('pagos_estancia as p')
            ->join('estancias as e', 'e.id', '=', 'p.estancia_id')
            ->where('e.empresa_id', Auth::user()->empresa_id)
            ->whereBetween('p.created_at', [
                $bufferDesde->copy()->setTime(12, 0, 0),
                $bufferHasta->copy()->setTime(12, 0, 0),
            ])
            ->selectRaw("DATE(DATE_SUB(p.created_at, INTERVAL 12 HOUR)) as biz_date, SUM(p.monto) as total")
            ->groupBy('biz_date')
            ->pluck('total', 'biz_date');

        $abonosMes = AbonoReserva::whereHas('reserva', fn($q) => $q->where('empresa_id', Auth::user()->empresa_id))
            ->whereBetween('created_at', [$bufferDesde, $bufferHasta])
            ->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', '-05:00')) as fecha, COUNT(*) as cnt, SUM(monto) as total")
            ->groupBy('fecha')
            ->get()->keyBy('fecha');

        $renovsMes = Historial::where('accion', 'renovacion')->where('entidad', 'Estancia')
            ->whereBetween('created_at', [$bufferDesde, $bufferHasta])
            ->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', '-05:00')) as fecha, COUNT(*) as cnt")
            ->groupBy('fecha')
            ->get()->keyBy('fecha');

        $diasMes = [];
        $d = $inicioMes->copy();
        while ($d->lte($finMes)) {
            $fs = $d->toDateString();
            $ci = $checkinsMes->get($fs);
            $ab = $abonosMes->get($fs);
            $rv = $renovsMes->get($fs);
            $diasMes[] = [
                'fecha'          => $d->copy(),
                'checkins'       => $ci ? (int) $ci->cnt : 0,
                'checkins_total' => $ci ? (float) $ci->total : 0.0,
                'reservas'       => $ab ? (int) $ab->cnt : 0,
                'reservas_total' => $ab ? (float) $ab->total : 0.0,
                'renovs'         => $rv ? (int) $rv->cnt : 0,
                // cobrado_dia = pagos del día hotelero + abonos del día (= mismo criterio que brutoDia)
                'cobrado_dia'    => (float) $pagosByBizDay->get($fs, 0) + ($ab ? (float) $ab->total : 0.0),
            ];
            $d->addDay();
        }

        $mesPrevio    = $mesActual->copy()->subMonth()->toDateString();
        $mesSiguiente = $mesActual->copy()->addMonth()->toDateString();
        $mesEsActual  = $mesActual->format('Y-m') === Carbon::now('America/Lima')->format('Y-m');

        return view('clientes.index', compact(
            'checkinHoy', 'fecha', 'esHoy', 'montoInicialPorEstancia',
            'seccionesTurnos', 'sinTurnoCheckins', 'sinTurnoRenovs', 'sinTurnoAbonos',
            'brutoDia', 'gastosDia', 'gastosEfectivoDia', 'entregasDia', 'entregasDiaTotal', 'cajaAhora', 'efectivoDia', 'yapeDia', 'posDia',
            'todosAbonosDia', 'abonosDiaMonto',
            'diasMes', 'mesActual', 'mesPrevio', 'mesSiguiente', 'mesEsActual'
        ));
    }

    public function registro()
    {
        $clientes = Cliente::where('empresa_id', Auth::user()->empresa_id)
            ->with(['estancias' => fn($q) => $q->orderBy('created_at')->with('recepcionista')])
            ->orderBy('nombre')
            ->get();
        return view('clientes.registro', compact('clientes'));
    }

    public function buscarDni(Request $request)
    {
        $cliente = Cliente::where('empresa_id', Auth::user()->empresa_id)
            ->where('numero_documento', trim((string) $request->dni))
            ->first();

        if ($cliente) {
            return response()->json([
                'encontrado' => true,
                'cliente'    => $cliente,
                'visitas'    => \App\Models\Estancia::where('cliente_id', $cliente->id)->count(),
            ]);
        }
        return response()->json(['encontrado' => false]);
    }

    public function create()
    {
        // todas las habitaciones; las no-disponibles se muestran en gris en la UI
        $habitaciones = Habitacion::orderBy('numero')->get();
        $taxistas = \App\Models\Taxista::where('empresa_id', Auth::user()->empresa_id)
            ->orderBy('nombre')->get();
        $migTiposDocumento = MigTipoDocumento::where('activo', true)->orderBy('nombre')->get();
        $migNacionalidades = MigNacionalidad::where('activo', true)->orderBy('nombre_es')->get();

        // Precio de temporada de esta noche por tipo (calendario). La noche
        // hotelera empieza a las 07:00: de madrugada sigue siendo la de ayer.
        $nocheHotel   = now()->hour < 7 ? today()->subDay() : today();
        $temporadaHoy = collect(app(\App\Services\TarifaDiaria::class)->precios($nocheHotel, $nocheHotel))
            ->map(fn ($porFecha) => $porFecha[$nocheHotel->toDateString()] ?? null)
            ->filter()
            ->all();

        return view('clientes.create', compact('habitaciones', 'taxistas', 'migTiposDocumento', 'migNacionalidades', 'temporadaHoy'));
    }

    public function show(Cliente $cliente)
    {
        // $cliente llega ya cargado por Route Model Binding
        return view('clientes.show', compact('cliente'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'           => 'required|string|max:255',
            'email'            => 'nullable|email',
            'telefono'         => 'nullable|string|max:20',
            'nacionalidad'     => 'nullable|string|max:100',
            'tipo_documento'   => 'nullable|string|max:50',
            'numero_documento' => 'nullable|string|max:20|unique:clientes,numero_documento',
            'whatsapp'         => 'nullable|string|max:20',
            'habitacion_id'    => 'required|exists:habitaciones,id',
            'num_huespedes'    => 'required|integer|min:1',
            'noches'           => 'required|integer|min:1',
            'checkout_fecha'   => 'required|date',
            'checkout_hora'    => 'required|date_format:H:i',
            'metodo_pago'      => 'required|string|in:efectivo,yape_plin,pos',
            'monto_cancelado'  => 'nullable|numeric|min:0',
            'tipo_deuda'       => 'nullable|string|in:cliente_debe,hotel_debe',
            'monto_deuda'      => 'nullable|numeric|min:0',
        ]);

        // Crear cliente
        $cliente = Cliente::create([
            'empresa_id'       => Auth::user()->empresa_id,
            'nombre'           => $request->nombre,
            'email'            => $request->email,
            'telefono'         => $request->telefono,
            'nacionalidad'     => $request->nacionalidad,
            'tipo_documento'   => $request->tipo_documento,
            'numero_documento' => $request->numero_documento,
            'whatsapp'         => $request->whatsapp,
        ]);

        // Crear estancia
        estancia::create([
            'empresa_id'      => Auth::user()->empresa_id,
            'cliente_id'      => $cliente->id,
            'habitacion_id'   => $request->habitacion_id,
            'checkin_fecha'   => (now()->hour < 7 ? today()->subDay() : today())->toDateString(),
            'checkin_hora'    => Carbon::now()->format('H:i'),
            'checkout_fecha'  => $request->checkout_fecha,
            'checkout_hora'   => $request->checkout_hora,
            'estado'          => 'pendiente',
            'num_huespedes'   => $request->num_huespedes,
            'noches'          => $request->noches,
            'metodo_pago'     => $request->metodo_pago,
            'monto_cancelado' => $request->monto_cancelado,
            'tipo_deuda'      => $request->tipo_deuda,
            'monto_deuda'     => $request->monto_deuda,
        ]);

        // Marcar habitación como ocupada
        Habitacion::find($request->habitacion_id)->update(['estado' => 'ocupada']);

        Historial::log('check_in', $cliente->nombre . ' — hab. ' . $request->habitacion_id, 'Cliente', $cliente->id);

        return redirect()->route('clientes.index')
                        ->with('success', 'Cliente y estancia creados correctamente.');
    }


/*
    public function store(Request $request)
    {

        $request->validate([
        
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email',
            'telefono' => 'nullable|string|max:20',
            'pais_origen' => 'nullable|string|max:100',
            'dni' => 'nullable|string|max:20|unique:clientes',
            // campos de estancia opcionales
            'habitacion_id'     => 'nullable|exists:habitaciones,id',
            'checkin_fecha'     => 'nullable|date',
            'checkin_hora'      => 'nullable|date_format:H:i',
            'checkout_fecha'    => 'nullable|date|after_or_equal:checkin_fecha',
            'checkout_hora'     => 'nullable|date_format:H:i',
        ]);

        DB::transaction(function () use ($request) {
            $cliente = Cliente::create([
                'empresa_id' => Auth::user()->empresa_id,
                'nombre' => $request->nombre,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'pais_origen' => $request->pais_origen,
                'dni' => $request->dni,
            ]);

            // si vienen datos suficientes para crear estancia, la creamos
            if ($request->filled('habitacion_id') && $request->filled('checkin_fecha') && $request->filled('checkout_fecha')) {
                $habitacion = Habitacion::findOrFail($request->habitacion_id);
                if ($habitacion->estado !== 'disponible') {
                    throw new \Exception('La habitación seleccionada no está disponible.');
                }

                estancia::create([
                    'empresa_id'   => Auth::user()->empresa_id,
                    'cliente_id'   => $cliente->id,
                    'habitacion_id'=> $request->habitacion_id,
                    'checkin_fecha'=> $request->checkin_fecha,
                    'checkin_hora' => $request->checkin_hora ?? '12:00',
                    'checkout_fecha'=> $request->checkout_fecha,
                    'checkout_hora'=> $request->checkout_hora ?? '12:00',
                    'estado'       => 'confirmada',
                ]);

                // marcar habitación ocupada
                $habitacion->update(['estado' => 'ocupada']);
            }
        });

        return redirect()->route('clientes.index')->with('success', 'Cliente (y estancia si se indicó) creados correctamente.');
    }
*/
    // edit, update, destroy siguen igual (si quieres añadir asignación en edit lo hacemos)



  public function edit(Cliente $cliente)
    {
        if (Auth::user()->rol === 'recepcionista') {
            abort(403);
        }

        $estancia = $cliente->estancias()->latest()->first();

        // Obtener habitaciones disponibles o la habitación ya reservada (para que aparezca en el select aunque esté ocupada por esta estancia)
        $habitaciones = Habitacion::where('estado', 'disponible')
            ->orWhere(function($query) use ($estancia) {
                if ($estancia) {
                    $query->where('id', $estancia->habitacion_id);
                }
            })->get();

        return view('clientes.edit', compact('cliente', 'estancia', 'habitaciones'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        if (Auth::user()->rol === 'recepcionista') {
            abort(403);
        }

        $request->validate([
            // Datos cliente
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email',
            'telefono' => 'nullable|string|max:20',
            'nacionalidad' => 'nullable|string|max:100',
            'tipo_documento' => 'nullable|string|max:50',
            'numero_documento' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:20',
            'dni' => 'nullable|string|max:20|unique:clientes,dni,' . $cliente->id,

            // Datos estancia
            'habitacion_id' => 'required|exists:habitaciones,id',
            'checkin_fecha' => 'required|date',
            'checkin_hora' => 'required|date_format:H:i',
            'checkout_fecha' => 'required|date|after_or_equal:checkin_fecha',
            'checkout_hora' => 'required|date_format:H:i',
            'noches' => 'nullable|integer|min:1',
            'metodo_pago' => 'nullable|string|max:50',
            'monto_cancelado' => 'nullable|numeric|min:0',
            'estado_reserva' => 'required|string',
        ]);

        // Actualizar datos del cliente
        $cliente->update($request->only([
            'nombre', 'email', 'telefono', 'nacionalidad', 'tipo_documento', 'numero_documento', 'whatsapp', 'dni'
        ]));

        // Actualizar o crear estancia relacionada
        $estancia = $cliente->estancias()->latest()->first();

        $datosReserva = [
            'empresa_id' => $cliente->empresa_id,
            'habitacion_id' => $request->habitacion_id,
            'checkin_fecha' => $request->checkin_fecha,
            'checkin_hora' => $request->checkin_hora,
            'checkout_fecha' => $request->checkout_fecha,
            'checkout_hora' => $request->checkout_hora,
            'noches' => $request->noches,
            'metodo_pago' => $request->metodo_pago,
            'monto_cancelado' => $request->monto_cancelado,
            'estado' => $request->estado_reserva,
        ];

        // Marcar habitación como ocupada si se cambió
        if ($estancia && $estancia->habitacion_id != $request->habitacion_id) {
            $estancia->habitacion->update(['estado' => 'disponible']); // liberar anterior
            $habitacionNueva = Habitacion::find($request->habitacion_id);
            $habitacionNueva->update(['estado' => 'ocupada']);
        }

        if ($estancia) {
            $estancia->update($datosReserva);
        } else {
            $cliente->estancias()->create($datosReserva);
        }

        Historial::log('cliente_editado', $cliente->nombre, 'Cliente', $cliente->id);

        return redirect()->route('clientes.index')->with('success', 'Cliente y estancia actualizados correctamente.');
    }



    public function destroy(Cliente $cliente)
    {
        Historial::log('cliente_eliminado', $cliente->nombre, 'Cliente', $cliente->id);
        $cliente->delete();
        return redirect()->route('clientes.index')->with('success', 'Cliente eliminado correctamente.');
    }

    public function historialCliente(Cliente $cliente)
    {
        $empresaId = Auth::user()->empresa_id;
        abort_if($cliente->empresa_id !== $empresaId, 403);

        $estancias = Estancia::with(['habitacion', 'recepcionista', 'recepcionistaCheckout', 'taxista', 'pagos.recepcionista'])
            ->where('cliente_id', $cliente->id)
            ->where('empresa_id', $empresaId)
            ->orderByDesc('checkin_fecha')
            ->orderByDesc('id')
            ->get();

        $estanciaIds = $estancias->pluck('id')->toArray();

        // Load all renovation historial at once (avoid N+1)
        $todoRenovHistorial = empty($estanciaIds) ? collect() :
            Historial::where('entidad', 'Estancia')
                ->whereIn('entidad_id', $estanciaIds)
                ->where('accion', 'renovacion')
                ->orderBy('created_at')
                ->get()
                ->groupBy('entidad_id');

        // Minimum pago id per estancia
        $primerosPorEstancia = empty($estanciaIds) ? [] :
            Pago::whereIn('estancia_id', $estanciaIds)
                ->select('estancia_id', DB::raw('MIN(id) as primer_id'))
                ->groupBy('estancia_id')
                ->pluck('primer_id', 'estancia_id')
                ->toArray();

        $tipoRowLabels = [
            'noche_completa'    => '+1 noche',
            'horas_adicionales' => 'Horas+',
            'tiempo_adicional'  => 'Late CO',
            'cobro_deuda'       => 'Deuda',
            'pago_taxista'      => 'Taxista',
        ];

        $estanciasConFilas = $estancias->map(function ($estancia) use ($todoRenovHistorial, $primerosPorEstancia, $tipoRowLabels) {
            $renovHistorial = $todoRenovHistorial->get($estancia->id, collect());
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

            $primerPagoId = $primerosPorEstancia[$estancia->id] ?? null;

            $filas = $pagos->map(function ($pago) use ($primerPagoId, $renovWindows, $estancia, $tipoRowLabels) {
                $esPrimero = $pago->id == $primerPagoId && is_null($pago->tipo);
                $esRenov   = $pago->es_renov;

                $noches   = '—';
                $checkout = trim(optional($estancia->checkout_fecha)->format('d/m') . ' ' . substr($estancia->checkout_hora ?? '', 0, 5));

                if ($esPrimero) {
                    $noches = $estancia->noches ?? '—';
                    $primeraRenov = $renovWindows->sortBy('desde')->first();
                    if ($primeraRenov) {
                        preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $primeraRenov['h']->detalle ?? '', $mp0);
                        if (isset($mp0[1])) {
                            $prevCO   = Carbon::parse($mp0[1]);
                            $checkout = $prevCO->format('d/m') . ' ' . $prevCO->format('H:i');
                        }
                    }
                } elseif ($esRenov) {
                    $ts    = $pago->created_at->timestamp;
                    $entry = $renovWindows->first(fn($w) => $ts >= $w['desde'] && $ts <= $w['hasta']);
                    if ($entry) {
                        $det = $entry['h']->detalle ?? '';
                        preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $det, $mp);
                        preg_match('/hasta (\d{2}\/\d{2}\/\d{4} \d{2}:\d{2})/', $det, $mh);
                        $prevDate  = isset($mp[1]) ? Carbon::parse($mp[1]) : null;
                        $nuevaDate = isset($mh[1]) ? Carbon::createFromFormat('d/m/Y H:i', $mh[1]) : null;
                        $dias      = ($prevDate && $nuevaDate) ? (int) abs($prevDate->diffInDays($nuevaDate)) : 0;
                        $noches    = $dias > 0 ? $dias : 'Renov.';
                        $checkout  = isset($mh[1]) ? substr($mh[1], 0, 5) : $checkout;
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

            return ['estancia' => $estancia, 'filas' => $filas];
        });

        $totalVisitas  = $estancias->count();
        $totalCobrado  = $estancias->sum(fn($e) => $e->pagos->sum('monto'));

        return view('clientes.historial', compact('cliente', 'estanciasConFilas', 'totalVisitas', 'totalCobrado'));
    }

    public function fichaDiaria(Request $request)
    {
        $empresaId = Auth::user()->empresa_id;

        $fechaNegocio = now()->hour < 7 ? today()->subDay() : today();
        $fecha  = $request->filled('fecha') ? Carbon::parse($request->fecha) : $fechaNegocio;
        $esHoy  = $fecha->toDateString() === $fechaNegocio->toDateString();

        $desdeDia = $fecha->copy()->setTime(7, 0, 0);
        $hastaDia = $fecha->copy()->addDay()->setTime(7, 0, 0);

        $pagos = Pago::with(['estancia.habitacion', 'estancia.cliente', 'recepcionista'])
            ->whereHas('estancia', fn($q) => $q->where('empresa_id', $empresaId))
            ->whereBetween('created_at', [$desdeDia, $hastaDia])
            ->orderBy('created_at')
            ->get();

        // First pago per estancia (globally, not just within window)
        $estanciaIds = $pagos->pluck('estancia_id')->unique()->values()->toArray();
        $primerasPorEstancia = [];
        if (!empty($estanciaIds)) {
            $primerasPorEstancia = Pago::whereIn('estancia_id', $estanciaIds)
                ->select('estancia_id', DB::raw('MIN(id) as primer_id'))
                ->groupBy('estancia_id')
                ->pluck('primer_id', 'estancia_id')
                ->toArray();
        }

        // Renovation historial for noches/checkout extraction
        $historialesRenov = Historial::where('empresa_id', $empresaId)
            ->where('accion', 'renovacion')
            ->whereBetween('created_at', [$desdeDia, $hastaDia])
            ->get();

        $tipoLabels = [
            'noche_completa'    => '+1 noche',
            'horas_adicionales' => 'Horas+',
            'tiempo_adicional'  => 'Late CO',
            'cobro_deuda'       => 'Deuda',
            'pago_taxista'      => 'Taxista',
        ];

        $filas = $pagos->map(function ($pago) use ($primerasPorEstancia, $historialesRenov, $tipoLabels) {
            $estancia  = $pago->estancia;
            $hab       = $estancia->habitacion;
            $esPrimero = ($primerasPorEstancia[$pago->estancia_id] ?? null) == $pago->id;
            $esRenov   = is_null($pago->tipo) && !$esPrimero;

            $noches   = '—';
            $checkout = trim(optional($estancia->checkout_fecha)->format('d/m') . ' ' . ($estancia->checkout_hora ? substr($estancia->checkout_hora, 0, 5) : ''));

            if ($esPrimero && is_null($pago->tipo)) {
                $noches = $estancia->noches ?? '—';
            } elseif ($esRenov) {
                $historial = $historialesRenov
                    ->where('entidad_id', $pago->estancia_id)
                    ->first(fn($h) => abs($h->created_at->timestamp - $pago->created_at->timestamp) <= 180);

                if ($historial) {
                    preg_match('/prev:(\d{4}-\d{2}-\d{2} \d{2}:\d{2})/', $historial->detalle ?? '', $mp);
                    preg_match('/hasta (\d{2}\/\d{2}\/\d{4} \d{2}:\d{2})/', $historial->detalle ?? '', $mh);
                    $prevDate  = isset($mp[1]) ? Carbon::parse($mp[1]) : null;
                    $nuevaDate = isset($mh[1]) ? Carbon::createFromFormat('d/m/Y H:i', $mh[1]) : null;
                    $dias = ($prevDate && $nuevaDate) ? (int) abs($prevDate->diffInDays($nuevaDate)) : 0;
                    $noches   = $dias > 0 ? $dias : 'Renov.';
                    $checkout = isset($mh[1]) ? substr($mh[1], 0, 5) : $checkout;
                } else {
                    $noches = 'Renov.';
                }
            } else {
                $noches = $tipoLabels[$pago->tipo] ?? ($pago->tipo ?? '—');
            }

            return [
                'fecha'         => $pago->created_at->format('d/m'),
                'hora'          => $pago->created_at->format('H:i'),
                'noches'        => $noches,
                'habitacion'    => $hab->numero ?? '—',
                'monto'         => number_format($pago->monto, 2),
                'metodo_pago'   => $pago->metodo_pago,
                'encargado'     => $pago->recepcionista->nombre ?? '—',
                'checkout'      => $checkout,
                'tipo_llegada'  => $estancia->tipo_llegada,
                'precio_noche'  => $hab ? number_format($hab->precio_noche, 2) : '—',
                'comision_taxi' => ($estancia->tipo_llegada === 'taxi' && $estancia->comision_taxi)
                                    ? number_format($estancia->comision_taxi, 2)
                                    : null,
                'tipo'          => $pago->tipo,
                'es_primero'    => $esPrimero,
                'es_renov'      => $esRenov,
                'cliente'       => $estancia->cliente->nombre ?? '—',
                'estancia_id'   => $estancia->id,
            ];
        });

        $totalEfectivo = $pagos->where('metodo_pago', 'efectivo')->sum('monto');
        $totalYape     = $pagos->where('metodo_pago', 'yape_plin')->sum('monto');
        $totalPos      = $pagos->where('metodo_pago', 'pos')->sum('monto');
        $totalGeneral  = $pagos->sum('monto');

        $ayer     = $fecha->copy()->subDay()->toDateString();
        $manana   = $fecha->copy()->addDay()->toDateString();
        $locale   = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        $diasSem  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        $fechaLabel = $diasSem[$fecha->dayOfWeek] . ', ' . $fecha->day . ' de ' . $locale[$fecha->month - 1];

        return view('clientes.ficha-diaria', compact(
            'filas', 'fecha', 'esHoy', 'ayer', 'manana', 'fechaLabel',
            'totalEfectivo', 'totalYape', 'totalPos', 'totalGeneral'
        ));
    }
}
