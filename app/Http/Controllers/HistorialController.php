<?php

namespace App\Http\Controllers;

use App\Models\Historial;
use App\Models\Usuario;
use Illuminate\Http\Request;

class HistorialController extends Controller
{
    public function index(Request $request)
    {
        // Marcar el momento en que el usuario visitó el historial para resetear el badge
        session(['historial_ultimo_visto' => now()->toDateTimeString()]);

        $query = Historial::with('usuario')
            ->where('empresa_id', 1)
            ->orderByDesc('created_at');

        if ($request->filled('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->filled('usuario_id')) {
            $query->where('usuario_id', $request->usuario_id);
        }

        if ($request->filled('fecha')) {
            $query->whereDate('created_at', $request->fecha);
        }

        $registros = $query->paginate(50)->withQueryString();
        $usuarios  = Usuario::where('empresa_id', 1)->orderBy('nombre')->get();
        $acciones  = Historial::$etiquetas;

        return view('historial.index', compact('registros', 'usuarios', 'acciones'));
    }
}
