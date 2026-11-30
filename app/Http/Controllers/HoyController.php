<?php

namespace App\Http\Controllers;

use App\Enums\EstadoReserva;
use App\Models\NocheGuardada;
use App\Models\Reserva;
use App\Models\Estancia;
use App\Models\Tarea;
use App\Models\TareaCompletacion;
use App\Models\Habitacion;
use App\Models\SolicitudHuesped;
use App\Models\ReservaTaxista;
use App\Services\ReservaSeguimientoService;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class HoyController extends Controller
{
    public function index(ReservaSeguimientoService $seguimiento)
    {
        $hoy = Carbon::today('America/Lima');
        $empresaId = Auth::user()->empresa_id;

        // Llegadas de hoy
        $llegadas = Reserva::where('empresa_id', $empresaId)
            ->whereDate('fecha_llegada', $hoy->toDateString())
            ->whereIn('estado', EstadoReserva::noCancelados())
            ->with(['abonos'])
            ->orderBy('hora_llegada')
            ->get();

        // Salidas de hoy
        $salidas = Estancia::where('empresa_id', $empresaId)
            ->where('estado', 'ocupada')
            ->whereDate('checkout_fecha', '<=', $hoy->toDateString())
            ->whereHas('habitacion', fn($q) => $q->where('estado', '!=', 'disponible'))
            ->with(['cliente', 'habitacion', 'pagos'])
            ->orderBy('checkout_fecha')
            ->orderBy('checkout_hora')
            ->get();

        // Estancias activas
        $estancias = Estancia::where('empresa_id', $empresaId)
            ->where('estado', 'ocupada')
            ->with(['cliente', 'habitacion'])
            ->orderBy('checkout_fecha')
            ->get();

        // Últimas reservas
        $ultimasReservas = Reserva::where('empresa_id', $empresaId)
            ->whereIn('estado', EstadoReserva::noCancelados())
            ->with(['abonos'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Mapa de habitaciones con huésped activo
        $habitacionesMapa = Habitacion::where('empresa_id', $empresaId)
            ->with(['estancias' => fn($q) => $q->where('estado', 'ocupada')->with('cliente')->latest()->limit(1)])
            ->orderBy('orden')
            ->orderBy('numero')
            ->get();

        // Solicitudes de huéspedes pendientes
        $solicitudesHuesped = SolicitudHuesped::where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->with(['estancia.cliente', 'habitacion'])
            ->latest()
            ->get();

        // Solicitudes de taxi pendientes
        $taxisPendientes = ReservaTaxista::where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->with('taxista')
            ->latest()
            ->get();

        // Conteos de habitaciones
        $cntDisponibles   = $habitacionesMapa->where('estado', 'disponible')->count();
        $cntOcupadas      = $habitacionesMapa->where('estado', 'ocupada')->count();
        $cntMantenimiento = $habitacionesMapa->where('estado', 'mantenimiento')->count();

        $ahoraLima = Carbon::now('America/Lima');

        $user          = Auth::user();
        $fechaNegocio  = ($ahoraLima->hour < 7)
            ? $ahoraLima->copy()->subDay()->toDateString()
            : $ahoraLima->toDateString();

        // Con turno abierto, las tareas y la nota son las de ESE turno (mañana, tarde, noche…).
        $cal     = app(\App\Services\CalificacionTurno::class);
        $miTurno = \App\Models\Turno::where('usuario_id', $user->id)->where('estado', 'abierto')
            ->whereNull('fin_turno')->latest('inicio_turno')->first();

        $tareasPorTipo = ($miTurno ? $cal->tareasDe($miTurno) : Tarea::where('empresa_id', $empresaId)
            ->where('activa', true)
            ->where(fn($q) => $q->whereNull('usuario_id')->orWhere('usuario_id', $user->id))
            ->orderBy('tipo')->orderBy('orden')
            ->get())
            ->groupBy('tipo');

        $tareasCompletadas = ($miTurno ? $cal->hechasDe($miTurno) : TareaCompletacion::where('usuario_id', $user->id)
            ->where('fecha_negocio', $fechaNegocio)
            ->pluck('tarea_id'))
            ->flip();

        $calificacion = $miTurno && in_array($user->rol, ['recepcionista', 'empleado'], true)
            ? $cal->calcular($miTurno) : null;

        // Bandeja de seguimiento de reservas (misma fuente que /reservas y el dashboard)
        $bandeja    = $seguimiento->bandeja();
        $contadores = $seguimiento->contadores();
        $pendientesDistintos = $seguimiento->totalPendiente();

        /* Noches guardadas a punto de caducar: si nadie las canjea, el huésped
           pierde la noche que pagó. Hay que llamarlo antes, no después. */
        $nochesPorVencer = NocheGuardada::where('empresa_id', $empresaId)
            ->porVencer()
            ->orderBy('vence_at')
            ->get();

        return view('hoy.index', compact(
            'pendientesDistintos', 'llegadas', 'salidas', 'estancias', 'ultimasReservas', 'hoy', 'ahoraLima',
            'tareasPorTipo', 'tareasCompletadas', 'calificacion',
            'habitacionesMapa', 'solicitudesHuesped', 'taxisPendientes',
            'cntDisponibles', 'cntOcupadas', 'cntMantenimiento',
            'bandeja', 'contadores', 'nochesPorVencer'
        ));
    }
}
