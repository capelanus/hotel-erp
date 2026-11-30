<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Services\HistorialHabitacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Historial de una habitación entre dos fechas: quién la ocupó, cuándo se
 * limpió, qué se reparó, qué pidió el huésped y quién hizo cada cosa.
 *
 * El personal de limpieza no accede: incluye lo que pagó cada huésped, y ya
 * hoy no tiene el historial general en su menú.
 */
class HistorialHabitacionController extends Controller
{
    /** Más de un año en una sola página sería ilegible y pesado. */
    private const RANGO_MAX_DIAS = 366;

    public function show(Request $request, HistorialHabitacion $historial, ?Habitacion $habitacion = null)
    {
        abort_if($request->user()->rol === 'limpieza', 403);

        $habitaciones = Habitacion::where('empresa_id', 1)->orderBy('numero')->get(['id', 'numero', 'tipo', 'estado']);
        $habitacion ??= $habitaciones->first();
        abort_unless($habitacion, 404);

        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ], [
            'hasta.after_or_equal' => 'La fecha «hasta» no puede ser anterior a «desde».',
        ]);

        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta) : Carbon::today();
        $desde = $request->filled('desde') ? Carbon::parse($request->desde) : $hasta->copy()->subDays(6);

        if ($desde->diffInDays($hasta) >= self::RANGO_MAX_DIAS) {
            throw ValidationException::withMessages(['hasta' => 'El rango no puede pasar de un año.']);
        }

        $desde = $desde->startOfDay();
        $hasta = $hasta->endOfDay();

        return view('habitaciones.historial', [
            'habitacion'   => $habitacion,
            'habitaciones' => $habitaciones,
            'desde'        => $desde,
            'hasta'        => $hasta,
            'eventos'      => $historial->eventos($habitacion, $desde, $hasta),
            'resumen'      => $historial->resumen($habitacion, $desde, $hasta),
            'categorias'   => HistorialHabitacion::CATEGORIAS,
        ]);
    }
}
