<?php

namespace App\Http\Controllers;

use App\Models\Tarea;
use App\Models\TareaCompletacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TareaController extends Controller
{
    private function fechaNegocio(): string
    {
        $ahora = now('America/Lima');
        return ($ahora->hour < 7 ? $ahora->subDay() : $ahora)->toDateString();
    }

    public function index()
    {
        $empresaId = Auth::user()->empresa_id;

        $recepcionistas = Usuario::where('empresa_id', $empresaId)
            ->where('rol', 'recepcionista')
            ->orderBy('nombre')
            ->get();

        $tareas = Tarea::where('empresa_id', $empresaId)
            ->with('usuario')
            ->orderBy('usuario_id')
            ->orderBy('tipo')
            ->orderBy('orden')
            ->get()
            ->groupBy(fn($t) => $t->usuario_id ?? 'todos');

        return view('tareas.index', compact('tareas', 'recepcionistas'));
    }

    public function create()
    {
        $recepcionistas = Usuario::where('empresa_id', Auth::user()->empresa_id)
            ->where('rol', 'recepcionista')
            ->orderBy('nombre')
            ->get();

        return view('tareas.create', compact('recepcionistas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'      => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:1000',
            'tipo'        => 'required|in:al_llegar,durante_turno,al_cerrar',
            'turno'       => 'nullable|in:manana,tarde,noche,dia',
            'usuario_id'  => 'nullable|exists:usuarios,id',
        ]);

        $maxOrden = Tarea::where('empresa_id', Auth::user()->empresa_id)
            ->where('usuario_id', $request->usuario_id ?: null)
            ->where('tipo', $request->tipo)
            ->max('orden') ?? 0;

        Tarea::create([
            'empresa_id'  => Auth::user()->empresa_id,
            'usuario_id'  => $request->usuario_id ?: null,
            'titulo'      => $request->titulo,
            'descripcion' => $request->descripcion ?: null,
            'tipo'        => $request->tipo,
            'turno'       => $request->turno ?: null,
            'orden'       => $maxOrden + 1,
            'activa'      => true,
        ]);

        return redirect()->route('tareas.index')->with('success', 'Tarea creada.');
    }

    public function edit(Tarea $tarea)
    {
        $recepcionistas = Usuario::where('empresa_id', Auth::user()->empresa_id)
            ->where('rol', 'recepcionista')
            ->orderBy('nombre')
            ->get();

        return view('tareas.edit', compact('tarea', 'recepcionistas'));
    }

    public function update(Request $request, Tarea $tarea)
    {
        $request->validate([
            'titulo'      => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:1000',
            'tipo'        => 'required|in:al_llegar,durante_turno,al_cerrar',
            'turno'       => 'nullable|in:manana,tarde,noche,dia',
            'usuario_id'  => 'nullable|exists:usuarios,id',
            'activa'      => 'boolean',
        ]);

        $tarea->update([
            'usuario_id'  => $request->usuario_id ?: null,
            'titulo'      => $request->titulo,
            'descripcion' => $request->descripcion ?: null,
            'tipo'        => $request->tipo,
            'turno'       => $request->turno ?: null,
            'activa'      => $request->boolean('activa', true),
        ]);

        return redirect()->route('tareas.index')->with('success', 'Tarea actualizada.');
    }

    public function destroy(Tarea $tarea)
    {
        $tarea->delete();
        return back()->with('success', 'Tarea eliminada.');
    }

    /** Turno abierto del usuario (el que se califica), si lo tiene. */
    private function turnoAbierto(): ?\App\Models\Turno
    {
        return \App\Models\Turno::where('usuario_id', Auth::id())
            ->where('estado', 'abierto')->whereNull('fin_turno')
            ->latest('inicio_turno')->first();
    }

    public function misTareas()
    {
        $user      = Auth::user();
        $fecha     = $this->fechaNegocio();
        $empresaId = $user->empresa_id;
        $turno     = $this->turnoAbierto();
        $cal       = app(\App\Services\CalificacionTurno::class);

        // Con turno abierto: solo las tareas de ese turno. Sin turno: todas las suyas.
        $tareas = $turno ? $cal->tareasDe($turno) : Tarea::where('empresa_id', $empresaId)
            ->where('activa', true)
            ->where(fn($q) => $q->whereNull('usuario_id')->orWhere('usuario_id', $user->id))
            ->orderBy('tipo')
            ->orderBy('orden')
            ->get();

        $completadas = ($turno ? $cal->hechasDe($turno) : TareaCompletacion::where('usuario_id', $user->id)
            ->where('fecha_negocio', $fecha)
            ->pluck('tarea_id'))
            ->flip();

        $porTipo = $tareas->groupBy('tipo');
        $calificacion = $turno && in_array($user->rol, ['recepcionista', 'empleado'], true) ? $cal->calcular($turno) : null;

        return view('tareas.mis-tareas', compact('porTipo', 'completadas', 'fecha', 'calificacion'));
    }

    public function toggleCompletacion(Request $request, Tarea $tarea)
    {
        $user  = Auth::user();
        $fecha = $this->fechaNegocio();
        $turno = $this->turnoAbierto();

        // La marca es del turno en curso; las antiguas (sin turno) valen por día.
        $existing = TareaCompletacion::where('tarea_id', $tarea->id)
            ->where('usuario_id', $user->id)
            ->where(fn ($q) => $turno
                ? $q->where('turno_id', $turno->id)->orWhere(fn ($q2) => $q2->whereNull('turno_id')->where('fecha_negocio', $fecha))
                : $q->where('fecha_negocio', $fecha))
            ->get();

        if ($existing->isNotEmpty()) {
            $existing->each->delete();
            $completada = false;
        } else {
            TareaCompletacion::create([
                'tarea_id'      => $tarea->id,
                'usuario_id'    => $user->id,
                'turno_id'      => $turno?->id,
                'fecha_negocio' => $fecha,
            ]);
            $completada = true;
        }

        $html = null;
        if ($turno && in_array($user->rol, ['recepcionista', 'empleado'], true)) {
            $html = view('turno.partials.calificacion', [
                'calificacion' => app(\App\Services\CalificacionTurno::class)->calcular($turno),
            ])->render();
        }

        return response()->json(['completada' => $completada, 'calificacion_html' => $html]);
    }
}
