<?php

namespace App\Http\Controllers;

use App\Services\CalendarioDisponibilidad;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Calendario de disponibilidad por tipo de habitación (estilo extranet de
 * Booking). Solo lectura: se calcula en vivo en cada carga, así que refleja
 * al instante las reservas de la web, las de recepción y las de Booking.
 */
class CalendarioController extends Controller
{
    private const DIAS = 28;

    public function index(Request $request, CalendarioDisponibilidad $calendario)
    {
        $request->validate(['desde' => 'nullable|date']);

        $hoy   = Carbon::today();
        $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : $hoy->copy();

        $datos = $calendario->rango($desde, self::DIAS);

        return view('calendario.index', $datos + [
            'anterior'  => $desde->copy()->subDays(14)->toDateString(),
            'siguiente' => $desde->copy()->addDays(14)->toDateString(),
            'esHoy'     => $desde->isSameDay($hoy),
            // Mismo permiso que el precio de las habitaciones (solo_admin).
            'puedeEditarPrecios' => in_array($request->user()->rol, ['admin', 'empleado'], true),
        ]);
    }
}
