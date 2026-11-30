<?php

namespace App\Http\Controllers;

use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Calificaciones de los turnos de recepción, para administración: quién
 * llega a tiempo, quién hace sus tareas y a quién le cuadra la caja.
 */
class CalificacionController extends Controller
{
    public function index(Request $request)
    {
        try {
            $mes = $request->query('mes')
                ? Carbon::createFromFormat('Y-m', $request->query('mes'))->startOfMonth()
                : Carbon::now()->startOfMonth();
        } catch (\Throwable $e) {
            $mes = Carbon::now()->startOfMonth();
        }
        $fin = $mes->copy()->endOfMonth();

        $turnos = Turno::with('usuario:id,nombre,rol')
            ->where('estado', 'cerrado')
            ->whereNotNull('calificacion')
            ->whereBetween('inicio_turno', [$mes, $fin])
            ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
            ->orderByDesc('inicio_turno')
            ->get();

        $parte = fn (Turno $t, string $k) => $t->calificacion_detalle['partes'][$k]['puntos'] ?? null;
        $prom  = fn ($col) => $col->filter(fn ($v) => $v !== null)->avg();

        $porPersona = $turnos->groupBy('usuario_id')->map(function ($g) use ($parte, $prom) {
            $tarde = $g->filter(fn ($t) => (int) $t->minutos_tarde > 5);

            return [
                'nombre'       => $g->first()->usuario?->nombre ?? '—',
                'turnos'       => $g->count(),
                'nota'         => round((float) $g->avg('calificacion'), 1),
                'tareas'       => $prom($g->map(fn ($t) => $parte($t, 'tareas'))),
                'puntualidad'  => $prom($g->map(fn ($t) => $parte($t, 'puntualidad'))),
                'caja'         => $prom($g->map(fn ($t) => $parte($t, 'caja'))),
                'registros'    => $prom($g->map(fn ($t) => $parte($t, 'registros'))),
                'tardanzas'    => $tarde->count(),
                'min_tarde'    => (int) $tarde->sum('minutos_tarde'),
                'peor_tarde'   => (int) max(0, (int) $g->max('minutos_tarde')),
                'sin_cierre'   => $g->filter(fn ($t) => $t->cerrado_manual === false)->count(),
            ];
        })->sortByDesc('nota')->values();

        return view('calificaciones.index', [
            'porPersona'   => $porPersona,
            'turnos'       => $turnos,
            'tituloMes'    => ucfirst($mes->locale('es')->isoFormat('MMMM [de] YYYY')),
            'mesAnterior'  => $mes->copy()->subMonthNoOverflow()->format('Y-m'),
            'mesSiguiente' => $mes->copy()->addMonthNoOverflow()->format('Y-m'),
            'esMesActual'  => $mes->isSameMonth(Carbon::now()),
            'pesos'        => config('calificacion.pesos'),
        ]);
    }
}
