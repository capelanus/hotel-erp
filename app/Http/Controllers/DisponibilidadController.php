<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use Illuminate\Http\Request;

class DisponibilidadController extends Controller
{
    public function index()
    {
        $habitacionesDisponibles = Habitacion::where('estado', 'disponible')->get();
        $habitacionesOcupadas = Habitacion::where('estado', 'ocupada')->get();
        $habitacionesNoDisponibles = Habitacion::whereIn('estado', ['limpieza', 'mantenimiento'])->get();

        return view('disponibilidad.index', compact(
            'habitacionesDisponibles',
            'habitacionesOcupadas',
            'habitacionesNoDisponibles'
        ));
    }
}
