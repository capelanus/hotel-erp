<?php

namespace App\Http\Controllers;

use App\Models\HorarioSemana;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class HorarioController extends Controller
{
    public function index(Request $request)
    {
        $semanaInicio = $request->filled('semana')
            ? Carbon::parse($request->semana)->startOfWeek(Carbon::MONDAY)
            : Carbon::now()->startOfWeek(Carbon::MONDAY);

        $asignaciones = HorarioSemana::with('usuario')
            ->where('empresa_id', 1)
            ->where('semana_inicio', $semanaInicio->toDateString())
            ->get()
            ->keyBy(fn($h) => $h->dia . '_' . $h->turno);

        $usuariosRecepcion = Usuario::where('empresa_id', 1)
            ->whereIn('rol', ['admin', 'empleado', 'recepcionista'])
            ->orderBy('nombre')
            ->get();

        $usuariosLimpieza = Usuario::where('empresa_id', 1)
            ->where('rol', 'limpieza')
            ->orderBy('nombre')
            ->get();

        $diasDates = [];
        for ($i = 0; $i < 7; $i++) {
            $diasDates[$i] = $semanaInicio->copy()->addDays($i);
        }

        $semanaPrev = $semanaInicio->copy()->subWeek()->toDateString();
        $semanaNext = $semanaInicio->copy()->addWeek()->toDateString();

        return view('horario.index', compact(
            'semanaInicio', 'asignaciones', 'usuariosRecepcion', 'usuariosLimpieza',
            'diasDates', 'semanaPrev', 'semanaNext'
        ));
    }

    public function guardar(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403);
        }

        $semanaInicio = Carbon::parse($request->semana_inicio)
            ->startOfWeek(Carbon::MONDAY)
            ->toDateString();

        HorarioSemana::where('empresa_id', 1)
            ->where('semana_inicio', $semanaInicio)
            ->delete();

        foreach ($request->input('turnos', []) as $key => $usuarioId) {
            if (!$usuarioId) continue;
            [$dia, $turno] = explode('_', $key, 2);
            HorarioSemana::create([
                'empresa_id'    => 1,
                'semana_inicio' => $semanaInicio,
                'dia'           => (int) $dia,
                'turno'         => $turno,
                'usuario_id'    => (int) $usuarioId,
            ]);
        }

        return back()->with('success', 'Horario guardado correctamente.');
    }
}
