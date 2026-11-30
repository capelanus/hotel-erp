<?php

namespace App\Http\Controllers;

use App\Models\Estancia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DesayunoController extends Controller
{
    public function index()
    {
        $empresaId = Auth::user()->empresa_id;

        // Día hotelero actual: desde las 7am de hoy (o ayer si es madrugada)
        $diaInicio = (Carbon::now()->hour >= 7)
            ? Carbon::today()->setTime(7, 0)
            : Carbon::yesterday()->setTime(7, 0);
        $diaFin = $diaInicio->copy()->addDay();

        // Huéspedes activos con desayuno pedido
        $estancias = Estancia::with(['cliente', 'habitacion'])
            ->where('empresa_id', $empresaId)
            ->where('desayuno', true)
            ->where('estado', 'ocupada')
            ->orderBy('desayuno_hora')
            ->orderBy('created_at')
            ->get();

        // También los que hicieron check-out hoy pero pidieron desayuno (para el control del día)
        $checkoutsHoy = Estancia::with(['cliente', 'habitacion'])
            ->where('empresa_id', $empresaId)
            ->where('desayuno', true)
            ->where('estado', 'finalizada')
            ->where('updated_at', '>=', $diaInicio)
            ->where('updated_at', '<', $diaFin)
            ->orderBy('desayuno_hora')
            ->get();

        $todas = $estancias->merge($checkoutsHoy)->sortBy('desayuno_hora');

        $totalDesayunos  = $todas->sum('desayuno_cantidad');
        $totalAgrandados = $todas->sum('desayuno_agrandado');

        // Agrupar por hora
        $porHora = $todas->groupBy('desayuno_hora');

        return view('desayunos.index', compact(
            'todas', 'porHora', 'totalDesayunos', 'totalAgrandados', 'diaInicio'
        ));
    }
}
