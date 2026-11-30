<?php

namespace App\Http\Controllers;

use App\Models\Estancia;
use App\Models\Habitacion;
use App\Services\CalendarioOcupacion;
use App\Services\ReservaSeguimientoService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(CalendarioOcupacion $calendarioServicio, ReservaSeguimientoService $seguimiento)
    {
        $habitaciones = Habitacion::orderBy('numero')->get();

        $rangeStart = today()->subMonths(2)->startOfDay();
        $rangeEnd   = today()->addMonths(2)->startOfDay();

        $calendario = $calendarioServicio->construir($rangeStart, $rangeEnd);

        // Próximas llegadas: reservas de verdad (antes se consultaban estancias
        // con estados que nunca se escriben, y el widget salía siempre vacío).
        $proximasReservas = $seguimiento->proximasLlegadas(60);
        $contadores       = $seguimiento->contadores();

        // KPIs del día (el día de negocio empieza a las 7am; 00-06:59 pertenece al día anterior)
        $fechaNegocio  = now()->hour < 7 ? today()->subDay() : today();
        $totalHab      = $habitaciones->count();
        $habOcupadas   = $habitaciones->where('estado', 'ocupada')->count();
        $enLimpieza    = $habitaciones->where('estado', 'mantenimiento')->count();
        $ingresosHoy   = Estancia::whereDate('checkin_fecha', $fechaNegocio)->sum('monto_cancelado');
        $checkoutsHoy  = Estancia::where('estado', 'finalizada')->whereDate('updated_at', $fechaNegocio)->count();
        $deudaTotal    = Estancia::where('estado', 'ocupada')->sum('monto_deuda');

        return view('dashboard', compact(
            'habitaciones', 'calendario', 'proximasReservas', 'contadores',
            'totalHab', 'habOcupadas', 'enLimpieza', 'ingresosHoy', 'checkoutsHoy', 'deudaTotal'
        ));
    }
}
