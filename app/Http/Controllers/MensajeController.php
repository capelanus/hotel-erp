<?php

namespace App\Http\Controllers;

use App\Models\Mensaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MensajeController extends Controller
{
    public function index()
    {
        $mensajes = Mensaje::with('usuario')
            ->where('empresa_id', 1)
            ->orderBy('created_at')
            ->get();

        return view('mensajes.index', compact('mensajes'));
    }

    public function store(Request $request)
    {
        $request->validate(['contenido' => 'required|string|max:1000']);

        $mensaje = Mensaje::create([
            'empresa_id' => 1,
            'usuario_id' => Auth::id(),
            'contenido'  => trim($request->contenido),
        ]);

        $mensaje->load('usuario');

        return response()->json([
            'id'          => $mensaje->id,
            'contenido'   => $mensaje->contenido,
            'nombre'      => $mensaje->usuario->nombre,
            'initials'    => mb_strtoupper(mb_substr($mensaje->usuario->nombre, 0, 2)),
            'tiempo'      => $mensaje->created_at->format('d/m H:i'),
            'es_mio'      => true,
            'can_delete'  => true,
            'delete_url'  => route('mensajes.destroy', $mensaje),
        ]);
    }

    public function destroy(Mensaje $mensaje)
    {
        $usuario = Auth::user();
        abort_unless($mensaje->usuario_id === $usuario->id || $usuario->rol === 'admin', 403);
        $mensaje->delete();
        return back()->with('success', 'Mensaje eliminado.');
    }

    public function nuevos(Request $request)
    {
        $desdeId = (int) $request->get('desde', 0);

        $mensajes = Mensaje::with('usuario')
            ->where('empresa_id', 1)
            ->where('id', '>', $desdeId)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'         => $m->id,
                'contenido'  => $m->contenido,
                'nombre'     => $m->usuario->nombre,
                'initials'   => mb_strtoupper(mb_substr($m->usuario->nombre, 0, 2)),
                'tiempo'     => $m->created_at->format('d/m H:i'),
                'es_mio'     => $m->usuario_id === Auth::id(),
                'can_delete' => $m->usuario_id === Auth::id() || Auth::user()->rol === 'admin',
                'delete_url' => route('mensajes.destroy', $m),
            ]);

        return response()->json($mensajes);
    }
}
