<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function api()
    {
        $notifs = Notificacion::where('empresa_id', 1)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get(['id', 'tipo', 'mensaje', 'habitacion_id', 'leida', 'created_at']);

        return response()->json([
            'no_leidas'       => Notificacion::noLeidas(),
            'notificaciones'  => $notifs,
        ]);
    }

    public function leerTodas()
    {
        Notificacion::where('empresa_id', 1)->where('leida', false)->update(['leida' => true]);
        return response()->json(['ok' => true]);
    }
}
