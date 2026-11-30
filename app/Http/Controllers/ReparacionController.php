<?php

namespace App\Http\Controllers;

use App\Models\Reparacion;
use App\Models\Habitacion;
use App\Models\Historial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReparacionController extends Controller
{
    public function index()
    {
        $empresaId = Auth::user()->empresa_id;
        $orden = request('orden', 'prioridad');

        $pendientes = Reparacion::with(['habitacion', 'reportadoPor'])
            ->where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->orderByRaw("FIELD(prioridad, 'alta', 'media', 'baja')")
            ->latest()
            ->get();

        if ($orden === 'habitacion') {
            $pendientes = $pendientes->sortBy(function ($r) {
                $num = $r->habitacion?->numero;
                return $num !== null ? (int) $num : 99999;
            })->values();
        }

        $resueltas = Reparacion::with(['habitacion', 'reportadoPor', 'resueltoPor'])
            ->where('empresa_id', $empresaId)
            ->where('estado', 'resuelta')
            ->orderByDesc('resuelto_at')
            ->limit(30)
            ->get();

        $habitaciones = Habitacion::orderBy('numero')->get();

        return view('reparaciones.index', compact('pendientes', 'resueltas', 'habitaciones', 'orden'));
    }

    public function imprimir()
    {
        $empresaId = Auth::user()->empresa_id;

        $pendientes = Reparacion::with(['habitacion', 'reportadoPor'])
            ->where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->get()
            ->sortBy(function ($r) {
                $num = $r->habitacion?->numero;
                return $num !== null ? (int) $num : 99999;
            })->values();

        return view('reparaciones.imprimir', compact('pendientes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'habitacion_id' => 'nullable|exists:habitaciones,id',
            'descripcion'   => 'required|string|max:500',
            'prioridad'     => 'required|string|in:baja,media,alta',
        ]);

        $reparacion = Reparacion::create([
            'empresa_id'       => Auth::user()->empresa_id,
            'habitacion_id'    => $request->habitacion_id,
            'descripcion'      => $request->descripcion,
            'prioridad'        => $request->prioridad,
            'reportado_por_id' => Auth::id(),
            'estado'           => 'pendiente',
        ]);

        $hab = $reparacion->habitacion?->numero ? 'Hab. ' . $reparacion->habitacion->numero : 'General';
        Historial::log('reparacion', $hab . ' — ' . $request->descripcion, 'Reparacion', $reparacion->id);

        return redirect()->route('reparaciones.index')->with('success', 'Reparación reportada.');
    }

    public function resolver(Request $request, Reparacion $reparacion)
    {
        $request->validate([
            'notas_resolucion' => 'nullable|string|max:500',
        ]);

        $reparacion->update([
            'estado'           => 'resuelta',
            'resuelto_por_id'  => Auth::id(),
            'resuelto_at'      => Carbon::now(),
            'notas_resolucion' => $request->notas_resolucion,
        ]);

        $hab = $reparacion->habitacion?->numero ? 'Hab. ' . $reparacion->habitacion->numero : 'General';
        Historial::log('reparacion_resuelta', $hab . ' — ' . $reparacion->descripcion, 'Reparacion', $reparacion->id);

        return back()->with('success', 'Reparación marcada como resuelta.');
    }

    public function reabrir(Reparacion $reparacion)
    {
        $reparacion->update([
            'estado'           => 'pendiente',
            'resuelto_por_id'  => null,
            'resuelto_at'      => null,
            'notas_resolucion' => null,
        ]);

        return back()->with('success', 'Reparación reabierta.');
    }

    public function destroy(Reparacion $reparacion)
    {
        abort_unless(Auth::user()->rol === 'admin' || $reparacion->reportado_por_id === Auth::id(), 403);
        $reparacion->delete();
        return back()->with('success', 'Reparación eliminada.');
    }
}
