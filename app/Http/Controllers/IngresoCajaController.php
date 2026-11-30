<?php

namespace App\Http\Controllers;

use App\Models\IngresoCaja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IngresoCajaController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'descripcion' => 'required|string|max:200',
            'monto'       => 'required|numeric|min:0.01',
        ]);

        IngresoCaja::create([
            'empresa_id'  => Auth::user()->empresa_id,
            'usuario_id'  => Auth::id(),
            'descripcion' => $request->descripcion,
            'monto'       => $request->monto,
        ]);

        return back()->with('success_ingreso', 'Ingreso de S/. ' . number_format($request->monto, 2) . ' registrado.');
    }

    public function destroy(IngresoCaja $ingresoCaja)
    {
        if ($ingresoCaja->usuario_id !== Auth::id() && Auth::user()->rol !== 'admin') {
            abort(403);
        }
        $ingresoCaja->delete();
        return back()->with('success_ingreso', 'Ingreso eliminado.');
    }
}
