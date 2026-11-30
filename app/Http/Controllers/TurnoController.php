<?php

namespace App\Http\Controllers;

use App\Models\Turno;
use App\Models\Estancia;
use App\Models\Pago;
use App\Models\Venta;
use App\Models\Gasto;
use App\Models\IngresoCaja;
use App\Models\Historial;
use App\Services\MovimientosDinero;
use App\Models\AbonoReserva;
use App\Models\Habitacion;
use App\Models\Taxista;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TurnoController extends Controller
{
    public function iniciarTurno()
    {
        $usuario = Auth::user();

        // Recepción: mismo camino que al iniciar sesión (un solo turno de
        // recepción a la vez, y queda anotado qué turno es).
        if (in_array($usuario->rol, ['recepcionista', 'empleado'], true)) {
            (new \App\Listeners\CrearTurnoLogin)->handle(new \Illuminate\Auth\Events\Login('web', $usuario, false));

            return back()->with('success', 'Turno iniciado.');
        }

        $yaAbierto = Turno::where('usuario_id', $usuario->id)
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->exists();
        if (!$yaAbierto) {
            Turno::create([
                'usuario_id'   => $usuario->id,
                'inicio_turno' => now(),
                'estado'       => 'abierto',
            ]);
        }
        return back()->with('success', 'Turno iniciado.');
    }

    public function terminarTurno()
    {
        $turno = Turno::where('usuario_id', Auth::id())
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->first();
        if ($turno) {
            $turno->update([
                'fin_turno' => now(),
                'estado'    => 'cerrado',
            ]);
        }
        return back()->with('success', 'Turno terminado.');
    }

    public function miTurno()
    {
        $usuario = Auth::user();

        // Si el corte de las 07:00 le cerró el turno y sigue trabajando, se le abre uno desde el corte.
        \App\Console\Commands\CortarTurnosDia::reabrirSiCortado($usuario);

        // Turno activo del usuario
        $turno = Turno::where('usuario_id', $usuario->id)
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->latest('inicio_turno')
            ->first();

        // Inicio del día hotelero (7am hoy, o 7am ayer si es madrugada)
        $diaHoteleroInicio = (Carbon::now()->hour >= 7)
            ? Carbon::today()->setTime(7, 0)
            : Carbon::yesterday()->setTime(7, 0);

        // Cada turno solo ve sus propios registros (desde su inicio_turno).
        // El banner de "turno cerrado hoy" cubre el caso de re-login en el mismo día.
        // Si el sistema le cerró el turno sin conteo (corte de las 07:00 o
        // entrada del siguiente), se le muestra ese turno para que lo cuente.
        $pendiente  = $turno ? null : Turno::pendienteDeConteo($usuario);
        $turnoRef   = $turno ?? $pendiente;
        $desde      = $turnoRef ? Carbon::parse($turnoRef->inicio_turno) : $diaHoteleroInicio;
        $desdeQuery = $desde;
        $hasta = $pendiente ? Carbon::parse($pendiente->fin_turno) : now();
        $hoy   = today();

        $checkins = Estancia::with(['cliente', 'habitacion'])
            ->where('recepcionista_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();

        $checkouts = Estancia::with(['cliente', 'habitacion'])
            ->where('recepcionista_checkout_id', $usuario->id)
            ->whereBetween('updated_at', [$desdeQuery, $hasta])
            ->where('estado', 'finalizada')
            ->get();

        $ventas = Venta::with(['detalles', 'habitacion'])
            ->where('usuario_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();

        $gastos = Gasto::with('taxista')
            ->where('usuario_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();

        // Los ingresos por estancia se calculan sobre los PAGOS (no la estancia)
        // así un abono recibido por otro recepcionista cuenta en SU turno.
        $pagosTurno = Pago::where('recepcionista_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->get();
        $ingresosEfectivo  = $pagosTurno->where('metodo_pago', 'efectivo')->sum('monto');
        $ingresosYape      = $pagosTurno->where('metodo_pago', 'yape_plin')->sum('monto');
        $ingresosPos       = $pagosTurno->where('metodo_pago', 'pos')->sum('monto');
        $ingresosTotalEst  = $pagosTurno->sum('monto');

        $ventasEfectivo    = $ventas->where('metodo_pago', 'efectivo')->sum('total');
        $ventasYape        = $ventas->where('metodo_pago', 'yape_plin')->sum('total');
        $ventasPos         = $ventas->where('metodo_pago', 'pos')->sum('total');
        $ventasTotal       = $ventas->sum('total');

        $abonosReservas    = AbonoReserva::with('reserva')
            ->where('usuario_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();
        $abonosTotal       = $abonosReservas->sum('monto');
        $abonosEfectivo    = $abonosReservas->where('metodo_pago', 'efectivo')->sum('monto');
        $abonosYape        = $abonosReservas->where('metodo_pago', 'yape_plin')->sum('monto');
        $abonosPos         = $abonosReservas->where('metodo_pago', 'pos')->sum('monto');
        $abonosTransf      = $abonosReservas->where('metodo_pago', 'transferencia')->sum('monto');

        // Merge abonos into income totals
        $ingresosEfectivo  += $abonosEfectivo;
        $ingresosYape      += $abonosYape + $abonosTransf;
        $ingresosPos       += $abonosPos;
        $ingresosTotalEst  += $abonosTotal;

        $gastosTotal       = $gastos->sum('monto');
        // Solo lo pagado en efectivo sale del cajón (la comisión del taxista,
        // por ejemplo, a veces se le paga por Yape).
        $gastosEfectivo    = $gastos->filter(fn ($g) => $g->esEfectivo())->sum('monto');

        $ingresosCaja = IngresoCaja::where('usuario_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();
        $ingresosCajaTotal = $ingresosCaja->sum('monto');

        // Efectivo entregado a administración: sale del cajón, no es gasto.
        $entregas = Gasto::entregas()->with('recibidoPor')
            ->where('usuario_id', $usuario->id)
            ->whereBetween('created_at', [$desdeQuery, $hasta])
            ->orderBy('created_at')
            ->get();
        $entregasTotal = (float) $entregas->sum('monto');

        // Con qué arranca: lo que contó el turno anterior (mismo día) o, si es
        // el primero del día, cero + lo del día anterior guardado para administración.
        $md  = app(MovimientosDinero::class);
        $arr = $md->arranque($desde, $turnoRef?->id);
        $efectivoRecibido = $arr['recibido'];
        $guardado         = $arr['guardado'];

        // Cada entrada y salida de dinero del turno, en orden de hora.
        $movimientos = $md->conSaldo($md->entre($desdeQuery, $hasta, $usuario->id), $efectivoRecibido, $guardado);

        // Las entregas que salieron de lo guardado no restan de lo cobrado en el turno.
        $entregasPropias = $entregasTotal - $movimientos['guardado_entregado'];
        $efectivoNeto = ($ingresosEfectivo + $ventasEfectivo + $ingresosCajaTotal) - $gastosEfectivo - $entregasPropias;

        // El recepcionista cuenta TODO lo que hay en caja, incluido lo que le
        // dejó el turno anterior: para comparar, lo esperado también lo incluye.
        $efectivoEsperado = $efectivoRecibido + $efectivoNeto;

        /* Para el cierre verificado: lo que el recepcionista tiene que
           comprobar a mano contra la realidad antes de cerrar. */
        $yapeEsperado = round($movimientos['totales']['yape_plin']['entrada'] - $movimientos['totales']['yape_plin']['salida'], 2);
        $posEsperado  = round($movimientos['totales']['pos']['entrada'], 2);
        $ocupadasAhora = Habitacion::where('empresa_id', $usuario->empresa_id)->where('estado', 'ocupada')
            ->with('estanciaActiva.cliente')->orderBy('numero')->get();
        $conSaldo = Estancia::where('empresa_id', $usuario->empresa_id)->where('estado', 'ocupada')
            ->where('tipo_deuda', 'cliente_debe')->where('monto_deuda', '>', 0)->with(['habitacion', 'cliente'])->get();
        $reservasPendientes = app(\App\Services\ReservaSeguimientoService::class)->totalPendiente();
        $cierre = [
            'yape_esperado'      => $yapeEsperado,
            'pos_esperado'       => $posEsperado,
            'ocupadas'           => $ocupadasAhora,
            'con_saldo'          => $conSaldo,
            'reservas_pendientes'=> $reservasPendientes,
            'gastos_n'           => $gastos->count(),
            'entregas_n'         => $entregas->count(),
        ];

        // Resumen financiero: lo que ingresó por cada medio desde que empezó
        // el turno (de 0). El de la noche lleva además el total de las 24 horas.
        $finanzas    = $md->ingresosPorMetodo($movimientos['totales']);
        $finanzasDia = $turnoRef && MovimientosDinero::esTurnoNoche($turnoRef)
            ? $md->resumenDia(MovimientosDinero::diaHoteleroDe($turnoRef)) : null;

        // Nota provisional del turno en curso (solo recepción).
        $calificacion = $turno && in_array($usuario->rol, ['recepcionista', 'empleado'], true)
            ? app(\App\Services\CalificacionTurno::class)->calcular($turno) : null;

        $categorias = \App\Models\Gasto::$categorias;

        $taxistas = Taxista::where('empresa_id', $usuario->empresa_id)
            ->orderBy('nombre')->get();

        // Turnos cerrados del mismo día hotelero (búsqueda en el día completo, no solo desde $desde)
        $turnosCerradosHoy = Turno::where('usuario_id', $usuario->id)
            ->where('estado', 'cerrado')
            ->where('inicio_turno', '>=', $diaHoteleroInicio)
            ->when($pendiente, fn ($q) => $q->where('id', '!=', $pendiente->id))
            ->orderByDesc('inicio_turno')
            ->get();

        // Receptionists available to hand off to (excluding self and limpieza; admin allowed for exceptional cases)
        $siguientesReceptores = Usuario::where('empresa_id', $usuario->empresa_id)
            ->whereNotIn('rol', ['limpieza'])
            ->where('id', '!=', $usuario->id)
            ->orderBy('nombre')
            ->get();

        return view('turno.mi-turno', compact(
            'checkins', 'checkouts', 'ventas', 'gastos', 'categorias', 'taxistas',
            'ingresosEfectivo', 'ingresosYape', 'ingresosPos', 'ingresosTotalEst',
            'ventasEfectivo', 'ventasYape', 'ventasPos', 'ventasTotal',
            'gastosTotal', 'gastosEfectivo', 'efectivoNeto', 'hoy', 'turno', 'desde', 'turnosCerradosHoy',
            'siguientesReceptores', 'abonosReservas', 'abonosTotal',
            'ingresosCaja', 'ingresosCajaTotal', 'efectivoRecibido', 'efectivoEsperado',
            'entregas', 'entregasTotal', 'entregasPropias', 'guardado', 'movimientos', 'cierre', 'calificacion',
            'finanzas', 'finanzasDia', 'pendiente', 'turnoRef', 'hasta'
        ));
    }

    public function cerrarTurno(Request $request)
    {
        $usuario = Auth::user();

        \App\Console\Commands\CortarTurnosDia::reabrirSiCortado($usuario);

        $turno = Turno::where('usuario_id', $usuario->id)
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->latest('inicio_turno')
            ->first();

        // El turno pudo haberse cerrado solo: al abrir el del siguiente recepcionista
        // se auto-cierran los demás, o el usuario envió el formulario dos veces.
        // En ese caso no mostramos 404: recuperamos su último turno del día y le
        // aplicamos igual los datos del cierre para no perder el conteo de caja.
        if (!$turno) {
            $turno = Turno::pendienteDeConteo($usuario) ?? Turno::where('usuario_id', $usuario->id)
                ->whereDate('fin_turno', today())
                ->latest('fin_turno')
                ->first();

            if (!$turno) {
                return redirect()->route('turno.mi')
                    ->with('error', 'No tienes un turno abierto para cerrar.');
            }
        }

        /* Cierre verificado a mano. Antes el efectivo contado venía en 0 por
           defecto y Yape/POS ni se pedían: casi todos los turnos cerraban con
           "contado S/ 0" y el cuadre no servía. Ahora el recepcionista escribe
           lo que cuenta, lo que ve en el celular y en el POS, marca cuatro
           comprobaciones y, si la caja no cuadra, explica por qué. */
        $reglas = [
            'efectivo_anterior'         => 'required|numeric|min:0',
            // Yape y POS son opcionales (02/11): si no los declara quedan en null.
            'yape_turno'                => 'nullable|numeric|min:0',
            'pos_turno'                 => 'nullable|numeric|min:0',
            'efectivo_caja_tienda'      => 'required|numeric|min:0',
            'motivo_diferencia'         => 'nullable|string|max:500',
            'notas'                     => 'nullable|string|max:500',
            'proximo_recepcionista_id'  => 'nullable|exists:usuarios,id',
        ];
        foreach (array_keys(Turno::CHECKS) as $check) {
            $reglas[$check] = 'accepted';
        }
        $mensajes = [
            'efectivo_anterior.required' => 'Cuenta el efectivo y escribe cuánto dejas en caja.',
            'motivo_diferencia.required' => 'La caja no cuadra: explica a qué se debe la diferencia.',
        ];
        foreach (Turno::CHECKS as $check => $texto) {
            $mensajes["{$check}.accepted"] = 'Falta confirmar: «' . $texto . '».';
        }
        $request->validate($reglas, $mensajes);

        // Lo que el sistema espera en este instante (misma cuenta que «Mi turno» y el reporte).
        $hasta     = $turno->fin_turno ? Carbon::parse($turno->fin_turno) : now();
        $arr       = app(MovimientosDinero::class)->arranque(Carbon::parse($turno->inicio_turno), $turno->id);
        $cuenta    = app(MovimientosDinero::class)->delTurno($turno, $arr['recibido'], $hasta, $arr['guardado']);
        $esperado  = (float) $cuenta['efectivo_final'];
        $yapeEsp   = round($cuenta['totales']['yape_plin']['entrada'] - $cuenta['totales']['yape_plin']['salida'], 2);
        $posEsp    = round($cuenta['totales']['pos']['entrada'], 2);
        $contado   = round((float) $request->efectivo_anterior, 2);
        $diferencia = round($contado - $esperado, 2);

        if (abs($diferencia) >= 0.01 && ! filled($request->motivo_diferencia)) {
            return back()->withInput()->withErrors([
                'motivo_diferencia' => sprintf('La caja no cuadra: contaste S/ %s y deberían haber S/ %s (%s S/ %s). Explica a qué se debe.',
                    number_format($contado, 2), number_format($esperado, 2),
                    $diferencia < 0 ? 'faltan' : 'sobran', number_format(abs($diferencia), 2)),
            ]);
        }

        $checks = [];
        foreach (array_keys(Turno::CHECKS) as $check) {
            $checks[$check] = true;
        }

        $turno->update([
            'fin_turno'                => $turno->fin_turno ?? now(),
            'efectivo_anterior'        => $contado,
            'efectivo_caja_tienda'     => $request->efectivo_caja_tienda,
            'yape_turno'               => filled($request->yape_turno) ? round((float) $request->yape_turno, 2) : null,
            'pos_turno'                => filled($request->pos_turno) ? round((float) $request->pos_turno, 2) : null,
            'notas'                    => $request->notas,
            'estado'                   => 'cerrado',
            'cerrado_manual'           => true,
            'efectivo_esperado_cierre' => $esperado,
            'yape_esperado_cierre'     => $yapeEsp,
            'pos_esperado_cierre'      => $posEsp,
            'motivo_diferencia'        => abs($diferencia) >= 0.01 ? $request->motivo_diferencia : null,
            'cierre_checks'            => $checks,
        ]);

        // historial.detalle es varchar(255): texto compacto y motivo recortado.
        Historial::log('turno_cerrado', \Illuminate\Support\Str::limit(
            $usuario->nombre . ' cerró turno · caja S/ ' . number_format($contado, 2) . ' / esperado ' . number_format($esperado, 2)
            . ' · ' . (abs($diferencia) < 0.01 ? 'cuadra' : ($diferencia < 0 ? 'faltan ' : 'sobran ') . number_format(abs($diferencia), 2) . ': ' . \Illuminate\Support\Str::limit((string) $request->motivo_diferencia, 80))
            . ' · Yape ' . (filled($request->yape_turno) ? number_format((float) $request->yape_turno, 2) : 'no declarado') . '/' . number_format($yapeEsp, 2)
            . ' · POS ' . (filled($request->pos_turno) ? number_format((float) $request->pos_turno, 2) : 'no declarado') . '/' . number_format($posEsp, 2),
            250), 'Turno', $turno->id);

        // La nota del turno: tareas, puntualidad, caja, registros y cierre.
        app(\App\Services\CalificacionTurno::class)->guardar($turno->fresh());

        // Automatically open the next receptionist's shift (single-shift rule enforced)
        if ($request->filled('proximo_recepcionista_id')) {
            $proximoId = (int) $request->proximo_recepcionista_id;
            // Close any other reception turnos still open (should be none after the one above, but be safe)
            Turno::where('estado', 'abierto')
                ->whereNull('fin_turno')
                ->where('usuario_id', '!=', $proximoId)
                ->whereHas('usuario', fn($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
                ->update(['fin_turno' => now(), 'estado' => 'cerrado', 'cerrado_manual' => false]);

            $yaAbierto = Turno::where('usuario_id', $proximoId)
                ->where('estado', 'abierto')
                ->whereNull('fin_turno')
                ->exists();
            if (!$yaAbierto) {
                app(\App\Services\CalificacionTurno::class)->fichar(Turno::create([
                    'usuario_id'   => $proximoId,
                    'inicio_turno' => now(),
                    'estado'       => 'abierto',
                ]));
            }
        }

        return redirect()->route('turno.reporte', $turno)->with('fin_turno', true);
    }

    public function reporte(Turno $turno)
    {
        $desde = Carbon::parse($turno->inicio_turno);
        $hasta = Carbon::parse($turno->fin_turno ?? now());
        $usuario = $turno->usuario;

        $checkins = Estancia::with([
                'cliente', 'habitacion',
                'pagos' => fn($q) => $q->whereBetween('created_at', [$desde, $hasta]),
            ])
            ->where('recepcionista_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();

        $ventas = Venta::with(['detalles'])
            ->where('usuario_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();

        $gastos = Gasto::where('usuario_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();

        // Habitaciones por tipo
        $habHoras   = $checkins->where('tipo_llegada', 'horas')->count();
        $habNoches  = $checkins->where('tipo_llegada', '!=', 'horas')->count();

        // Ingresos hotel = pagos recibidos por este recepcionista en su ventana de turno
        $pagosTurno = Pago::where('recepcionista_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->get();
        $hotelEfectivo = $pagosTurno->where('metodo_pago', 'efectivo')->sum('monto');
        $hotelYape     = $pagosTurno->where('metodo_pago', 'yape_plin')->sum('monto');
        $hotelPos      = $pagosTurno->where('metodo_pago', 'pos')->sum('monto');
        $hotelTotal    = $pagosTurno->sum('monto');

        // Adelantos de reservas cobrados en este turno: entran a caja aquí,
        // no en el turno del check-in (ver adelantosPorMetodo()).
        $adelantos = AbonoReserva::with('reserva')
            ->where('usuario_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();
        $ad = $this->adelantosPorMetodo($adelantos);
        $hotelEfectivo += $ad['efectivo'];
        $hotelYape     += $ad['yape'];
        $hotelPos      += $ad['pos'];
        $hotelTotal    += $ad['total'];
        $adelantosTotal = $ad['total'];

        // Ingresos tienda por método
        $tiendaEfectivo = $ventas->where('metodo_pago', 'efectivo')->sum('total');
        $tiendaYape     = $ventas->where('metodo_pago', 'yape_plin')->sum('total');
        $tiendaPos      = $ventas->where('metodo_pago', 'pos')->sum('total');
        $tiendaTotal    = $ventas->sum('total');

        // Ingresos misceláneos a caja
        $ingresosCaja = IngresoCaja::where('usuario_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();
        $ingresosCajaTotal = $ingresosCaja->sum('monto');

        $ingresoBruto = $hotelTotal + $tiendaTotal + $ingresosCajaTotal;

        // Gastos (todos en efectivo)
        /* Todos los gastos restan del ingreso neto; solo los pagados en
           efectivo salen del cajón. Antes se trataban todos como efectivo y
           una comisión pagada por Yape hacía esperar menos efectivo del que
           había. */
        $gastosTotal    = (float) $gastos->sum('monto');
        $gastosEfectivo = (float) $gastos->filter(fn ($g) => $g->esEfectivo())->sum('monto');
        $gastosYape     = $gastosTotal - $gastosEfectivo;

        /* Comisiones taxi: SOLO referencia. La comisión realmente pagada ya está
           en $gastos (categoria comision_taxi), así que restarla otra vez aquí
           la descontaba dos veces y dejaba la caja esperada por debajo de la
           real. Mismo criterio que calcularResumenDia(). */
        $comisionesTotal = $checkins->where('tipo_llegada', 'taxi')
            ->sum(fn($e) => $e->comision_taxi ?? 0);

        $ingresoNeto = $ingresoBruto - $gastosTotal;

        // Efectivo entregado a administración durante el turno: sale del
        // cajón, así que se descuenta del esperado, pero no es un gasto.
        $entregas = Gasto::entregas()->with('recibidoPor')
            ->where('usuario_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')
            ->get();
        $entregasTotal = (float) $entregas->sum('monto');

        // Efectivo del turno = efectivo cobrado - gastos en efectivo - entregas
        $efectivoTurno = ($hotelEfectivo + $tiendaEfectivo + $ingresosCajaTotal) - $gastosEfectivo - $entregasTotal;

        /* Cuadre de caja. turnos.efectivo_anterior es, a pesar del nombre, lo
           que el recepcionista CONTÓ en caja al cerrar: el formulario lo pide
           como «Efectivo en caja (contado)». Antes se leía como lo que dejó el
           turno anterior y se le sumaba el efectivo del turno, contando dos
           veces lo cobrado (turno 634: contó 210, el reporte decía 370).
           Lo recibido sale del conteo con el que cerró el turno previo. */
        $arr = app(MovimientosDinero::class)->arranque(Carbon::parse($turno->inicio_turno), $turno->id);
        $efectivoRecibido = $arr['recibido'];
        $guardado         = $arr['guardado'];
        $movimientos      = app(MovimientosDinero::class)->delTurno($turno, $efectivoRecibido, $hasta, $guardado);
        // Lo entregado de lo guardado (primer turno del día) no sale de la cuenta del turno.
        $entregasPropias  = $entregasTotal - $movimientos['guardado_entregado'];
        $efectivoTurno   += $movimientos['guardado_entregado'];
        $efectivoEsperado = $efectivoRecibido + $efectivoTurno;
        $efectivoContado  = (float) $turno->efectivo_anterior;
        $diferenciaCaja   = round($efectivoContado - $efectivoEsperado, 2);

        // Transacciones (check-ins + ventas) para listado derecho
        $transacciones = collect();
        $pagosDelTurno = Pago::with(['estancia.cliente'])
            ->where('recepcionista_id', $turno->usuario_id)
            ->whereBetween('created_at', [$desde, $hasta])
            ->get();
        foreach ($pagosDelTurno as $p) {
            $transacciones->push([
                'hora'   => Carbon::parse($p->created_at)->format('H:i'),
                'monto'  => $p->monto,
                'medio'  => strtoupper(str_replace(['yape_plin','efectivo','pos'], ['YAPE','EFECT','POS'], $p->metodo_pago)),
                'obs'    => $p->estancia?->cliente?->nombre ?? '',
            ]);
        }
        foreach ($ventas as $v) {
            $transacciones->push([
                'hora'   => Carbon::parse($v->created_at)->format('H:i'),
                'monto'  => $v->total,
                'medio'  => strtoupper(str_replace(['yape_plin','efectivo','pos'], ['YAPE','EFECT','POS'], $v->metodo_pago ?? '')),
                'obs'    => 'Tienda',
            ]);
        }
        foreach ($ingresosCaja as $inc) {
            $transacciones->push([
                'hora'   => Carbon::parse($inc->created_at)->format('H:i'),
                'monto'  => $inc->monto,
                'medio'  => 'EFECT',
                'obs'    => $inc->descripcion,
            ]);
        }
        foreach ($adelantos as $a) {
            $transacciones->push([
                'hora'   => Carbon::parse($a->created_at)->format('H:i'),
                'monto'  => $a->monto,
                'medio'  => strtoupper(str_replace(['yape_plin','efectivo','pos','transferencia'], ['YAPE','EFECT','POS','TRANSF'], $a->metodo_pago)),
                'obs'    => 'Adelanto reserva ' . ($a->reserva?->codigo ?? '#' . $a->reserva_id)
                            . ($a->reserva?->nombre_huesped ? ' — ' . $a->reserva->nombre_huesped : ''),
            ]);
        }
        $transacciones = $transacciones->sortBy('hora')->values();

        // Turno noche = empieza a las 19:00 o después
        // El día hotelero va de 07:00 de un día a 07:00 del día siguiente
        $esUltimoTurno = MovimientosDinero::esTurnoNoche($turno);

        // Resumen financiero del turno (empieza de 0) y, en el de la noche, el del día completo.
        $finanzas    = app(MovimientosDinero::class)->ingresosPorMetodo($movimientos['totales']);
        $finanzasDia = $esUltimoTurno
            ? app(MovimientosDinero::class)->resumenDia(MovimientosDinero::diaHoteleroDe($turno)) : null;

        $resumenDia = null;
        if ($esUltimoTurno) {
            // Día hotelero: desde las 07:00 del día en que comienza el turno noche
            // hasta las 07:00 del día siguiente (cuando termina el turno noche)
            $diaInicio = MovimientosDinero::diaHoteleroDe($turno);
            $diaFin    = $diaInicio->copy()->addDay(); // 07:00 del día siguiente

            // Obtener los otros turnos del día (excluimos el actual para evitar duplicado,
            // ya que al llegar aquí el turno ya está en estado 'cerrado')
            $turnosDia = Turno::where('estado', 'cerrado')
                ->where('id', '!=', $turno->id)
                ->where('inicio_turno', '>=', $diaInicio)
                ->where('inicio_turno', '<',  $diaFin)
                ->whereHas('usuario', fn($q) => $q->whereNotIn('rol', ['limpieza', 'admin']))
                ->with('usuario')
                ->orderBy('inicio_turno')
                ->get();

            $turnosDia->push($turno);

            $resumenDia = $this->calcularResumenDia($turnosDia, $diaInicio, $diaFin);
        }

        // Nota del turno: la guardada al cerrar; si es un turno de recepción cerrado sin nota, se calcula ahora.
        $calificacion = $turno->calificacion_detalle;
        if (! $calificacion && $turno->estado === 'cerrado' && in_array($usuario?->rol, ['recepcionista', 'empleado'], true)) {
            $calificacion = app(\App\Services\CalificacionTurno::class)->guardar($turno);
        }

        return view('turno.reporte', compact('calificacion',
            'turno', 'usuario', 'desde', 'hasta',
            'ingresosCaja', 'ingresosCajaTotal',
            'habHoras', 'habNoches',
            'hotelEfectivo', 'hotelYape', 'hotelPos', 'hotelTotal',
            'tiendaEfectivo', 'tiendaYape', 'tiendaPos', 'tiendaTotal',
            'ingresoBruto', 'gastosEfectivo', 'gastosTotal', 'gastosYape', 'comisionesTotal', 'ingresoNeto',
            'efectivoTurno', 'adelantos', 'adelantosTotal', 'entregas', 'entregasTotal', 'entregasPropias', 'guardado',
            'efectivoRecibido', 'efectivoEsperado', 'efectivoContado', 'diferenciaCaja',
            'transacciones', 'gastos', 'checkins', 'ventas', 'esUltimoTurno', 'resumenDia', 'movimientos',
            'finanzas', 'finanzasDia'
        ));
    }

    public function resumenDiaPorFecha($fecha)
    {
        if (!session('checkins_autorizado') && Auth::user()->rol !== 'admin') {
            return redirect()->route('estancias.checkinsAcceso');
        }

        $dia       = Carbon::parse($fecha);
        $diaInicio = $dia->copy()->setTime(7, 0, 0);
        $diaFin    = $diaInicio->copy()->addDay();

        $turnos = Turno::where('estado', 'cerrado')
            ->where('inicio_turno', '>=', $diaInicio)
            ->where('inicio_turno', '<',  $diaFin)
            ->whereHas('usuario', fn($q) => $q->whereNotIn('rol', ['limpieza', 'admin']))
            ->with('usuario')
            ->orderBy('inicio_turno')
            ->get();

        if ($turnos->isEmpty()) {
            abort(404, 'No hay turnos cerrados para este día.');
        }

        $resumen = $this->calcularResumenDia($turnos, $diaInicio, $diaFin);

        // Per-turno breakdown
        $detallesTurnos = $turnos->map(function ($turno) {
            $desde = Carbon::parse($turno->inicio_turno);
            $hasta = Carbon::parse($turno->fin_turno ?? now());

            $pagos = Pago::where('recepcionista_id', $turno->usuario_id)
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();
            $ad = $this->adelantosPorMetodo(
                AbonoReserva::where('usuario_id', $turno->usuario_id)
                    ->whereBetween('created_at', [$desde, $hasta])
                    ->get()
            );
            $ventas = Venta::where('usuario_id', $turno->usuario_id)
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();
            $gastos = Gasto::where('usuario_id', $turno->usuario_id)
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();
            $checkins = Estancia::where('recepcionista_id', $turno->usuario_id)
                ->whereBetween('created_at', [$desde, $hasta])
                ->with('habitacion')
                ->get();

            // comision_taxi es el monto acordado al check-in (informativo).
            // Las comisiones realmente pagadas ya están en $gastos (categoria='comision_taxi'),
            // así que no se deducen por separado para evitar doble conteo.
            $comisiones = $checkins->where('tipo_llegada', 'taxi')
                ->sum(fn($e) => $e->comision_taxi ?? 0);

            $bruto = $pagos->sum('monto') + $ad['total'] + $ventas->sum('total');
            $neto  = $bruto - $gastos->sum('monto');
            $entregas = Gasto::entregas()->with('recibidoPor')->where('usuario_id', $turno->usuario_id)
                ->whereBetween('created_at', [$desde, $hasta])->get();

            return [
                'turno'          => $turno,
                'desde'          => $desde,
                'hasta'          => $hasta,
                'hab_horas'      => $checkins->where('tipo_llegada', 'horas')->count(),
                'hab_noches'     => $checkins->where('tipo_llegada', '!=', 'horas')->count(),
                'hotel_efectivo' => $pagos->where('metodo_pago', 'efectivo')->sum('monto') + $ad['efectivo'],
                'hotel_yape'     => $pagos->where('metodo_pago', 'yape_plin')->sum('monto') + $ad['yape'],
                'hotel_pos'      => $pagos->where('metodo_pago', 'pos')->sum('monto') + $ad['pos'],
                'hotel_total'    => $pagos->sum('monto') + $ad['total'],
                'adelantos'      => $ad['total'],
                'tienda_efectivo'=> $ventas->where('metodo_pago', 'efectivo')->sum('total'),
                'tienda_yape'    => $ventas->where('metodo_pago', 'yape_plin')->sum('total'),
                'tienda_pos'     => $ventas->where('metodo_pago', 'pos')->sum('total'),
                'tienda_total'   => $ventas->sum('total'),
                'gastos_lista'   => $gastos,
                'gastos'         => $gastos->sum('monto'),
                'comisiones'     => $comisiones,
                'ingreso_bruto'  => $bruto,
                'ingreso_neto'   => $neto,
                'entregas_lista' => $entregas,
                'entregas'       => (float) $entregas->sum('monto'),
            ];
        });

        /* Movimientos de dinero del día, turno por turno (incluido el que
           sigue abierto), con el efectivo que debería haber en caja después
           de cada uno. Lo que registró alguien fuera de un turno de
           recepción (por ejemplo, administración) va en un bloque aparte. */
        $md = app(MovimientosDinero::class);
        $turnosRecepcion = Turno::with('usuario')
            ->where('inicio_turno', '<', $diaFin)
            ->where(fn ($q) => $q->whereNull('fin_turno')->orWhere('fin_turno', '>', $diaInicio))
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->orderBy('inicio_turno')
            ->get();
        $asignados = collect();
        $movimientosTurnos = $turnosRecepcion->map(function ($t) use ($md, &$asignados) {
            // El turno completo, aunque empiece antes de las 07:00 o termine
            // después: si se recorta, el efectivo corrido no cuadra con lo
            // que recibió ni con lo que contó al cerrar.
            $desde = Carbon::parse($t->inicio_turno);
            $hasta = $t->fin_turno ? Carbon::parse($t->fin_turno) : now();
            $movs  = $md->entre($desde, $hasta, $t->usuario_id);
            $asignados = $asignados->merge($movs->pluck('clave'));
            $arr   = $md->arranque(Carbon::parse($t->inicio_turno), $t->id);

            return [
                'turno'   => $t,
                'desde'   => $desde,
                'hasta'   => $hasta,
                'bloque'  => $md->conSaldo($movs, $arr['recibido'], $arr['guardado']),
                'contado' => $t->estado === 'cerrado' ? (float) $t->efectivo_anterior : null,
            ];
        })->filter(fn ($x) => $x['bloque']['movimientos']->isNotEmpty())->values();

        $fueraDeTurno = $md->conSaldo(
            $md->entre($diaInicio, $diaFin)->reject(fn ($m) => $asignados->contains($m['clave']))->values()
        );

        return view('turno.resumen-dia', compact('resumen', 'detallesTurnos', 'dia', 'movimientosTurnos', 'fueraDeTurno'));
    }

    private function calcularResumenDia($turnos, $diaInicio, $diaFin): array
    {
        // Capturamos TODAS las transacciones del día hotelero por ventana de tiempo,
        // independientemente de qué empleado las registró.
        $checkinsDia = Estancia::with(['habitacion', 'cliente', 'recepcionista'])
            ->where('created_at', '>=', $diaInicio)
            ->where('created_at', '<',  $diaFin)
            ->orderBy('created_at')
            ->get();

        $ventasDia = Venta::with(['detalles.producto', 'usuario'])
            ->where('created_at', '>=', $diaInicio)
            ->where('created_at', '<',  $diaFin)
            ->orderBy('created_at')
            ->get();

        $gastosDia = Gasto::where('created_at', '>=', $diaInicio)
            ->where('created_at', '<',  $diaFin)
            ->get();
        // Cada entrega cuenta en el día del turno en que se hizo.
        $entregasDia = app(MovimientosDinero::class)->entregasDelDia($diaInicio);

        $comisionesDia = $checkinsDia->where('tipo_llegada', 'taxi')
            ->sum(fn($e) => $e->comision_taxi ?? 0);

        // Ingresos hotel del día = pagos creados dentro de la ventana del día hotelero
        $pagosDia = Pago::where('created_at', '>=', $diaInicio)
            ->where('created_at', '<',  $diaFin)
            ->get();
        // Adelantos de reservas cobrados en el día, por quien sea.
        $ad = $this->adelantosPorMetodo(
            AbonoReserva::where('created_at', '>=', $diaInicio)
                ->where('created_at', '<',  $diaFin)
                ->get()
        );
        $hotelTotal  = $pagosDia->sum('monto') + $ad['total'];
        $tiendaTotal = $ventasDia->sum('total');
        $gastosTotal = $gastosDia->sum('monto');
        $ingresoBruto = $hotelTotal + $tiendaTotal;

        // comisionesDia: monto acordado al hacer check-in taxi (informativo).
        // Las comisiones realmente pagadas ya están en gastosDia (categoria='comision_taxi'),
        // por lo que el neto solo deduce gastos reales para evitar doble conteo.
        return [
            'fecha'          => $diaInicio->format('d/m/Y'),
            'hab_horas'      => $checkinsDia->where('tipo_llegada', 'horas')->count(),
            'hab_noches'     => $checkinsDia->where('tipo_llegada', '!=', 'horas')->count(),
            'hotel_efectivo' => $pagosDia->where('metodo_pago', 'efectivo')->sum('monto') + $ad['efectivo'],
            'hotel_yape'     => $pagosDia->where('metodo_pago', 'yape_plin')->sum('monto') + $ad['yape'],
            'hotel_pos'      => $pagosDia->where('metodo_pago', 'pos')->sum('monto') + $ad['pos'],
            'hotel_total'    => $hotelTotal,
            'adelantos'      => $ad['total'],
            'tienda_efectivo'=> $ventasDia->where('metodo_pago', 'efectivo')->sum('total'),
            'tienda_yape'    => $ventasDia->where('metodo_pago', 'yape_plin')->sum('total'),
            'tienda_pos'     => $ventasDia->where('metodo_pago', 'pos')->sum('total'),
            'tienda_total'   => $tiendaTotal,
            'ingreso_bruto'  => $ingresoBruto,
            'gastos'         => $gastosTotal,
            'comisiones'     => $comisionesDia,
            'ingreso_neto'   => $ingresoBruto - $gastosTotal,
            'entregas'       => (float) $entregasDia->sum('monto'),
            'entregas_lista' => $entregasDia,
            'turnos'         => $turnos,
            'checkins_dia'   => $checkinsDia,
            'ventas_dia'     => $ventasDia,
        ];
    }

    /**
     * Adelantos de reserva sumados por método de pago.
     *
     * Un adelanto entra a caja en el turno en que se cobra, igual que lo
     * cuenta «Mi turno». Cuando la reserva hace check-in, esos adelantos se
     * reproducen en la estancia como pagos de tipo abono_reserva, que el
     * scope 'caja' de Pago deja fuera: así no se cuentan dos veces.
     *
     * La transferencia se suma con Yape, como en «Mi turno»: ambos son dinero
     * que no está en el cajón y se cuadran contra el celular o el banco.
     *
     * @return array{efectivo: float, yape: float, pos: float, total: float}
     */
    private function adelantosPorMetodo($adelantos): array
    {
        return [
            'efectivo' => (float) $adelantos->where('metodo_pago', 'efectivo')->sum('monto'),
            'yape'     => (float) $adelantos->whereIn('metodo_pago', ['yape_plin', 'transferencia'])->sum('monto'),
            'pos'      => (float) $adelantos->where('metodo_pago', 'pos')->sum('monto'),
            'total'    => (float) $adelantos->sum('monto'),
        ];
    }
}
