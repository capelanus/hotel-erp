<?php

namespace App\Http\Controllers;

use App\Models\GastoHotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GastoHotelController extends Controller
{
    public function index()
    {
        $gastos     = GastoHotel::where('empresa_id', Auth::user()->empresa_id)
            ->orderBy('categoria')->orderBy('nombre')->get();
        $total      = $gastos->sum('monto');
        $porCateg   = $gastos->groupBy('categoria');
        $categorias = GastoHotel::$categorias;
        $colores    = GastoHotel::$categoriasColores;

        return view('gastos-hotel.index', compact('gastos', 'total', 'porCateg', 'categorias', 'colores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:100',
            'categoria'   => 'required|in:' . implode(',', array_keys(GastoHotel::$categorias)),
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'nullable|in:efectivo,yape_plin,transferencia',
            'notas'       => 'nullable|string|max:500',
        ]);

        GastoHotel::create([
            'empresa_id'  => Auth::user()->empresa_id,
            'nombre'      => $request->nombre,
            'categoria'   => $request->categoria,
            'monto'       => $request->monto,
            'metodo_pago' => $request->metodo_pago,
            'notas'       => $request->notas,
        ]);

        return redirect()->route('gastos-hotel.index')->with('success', 'Gasto registrado correctamente.');
    }

    public function update(Request $request, GastoHotel $gastoHotel)
    {
        abort_unless($gastoHotel->empresa_id === Auth::user()->empresa_id, 403);

        $request->validate([
            'nombre'      => 'required|string|max:100',
            'categoria'   => 'required|in:' . implode(',', array_keys(GastoHotel::$categorias)),
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'nullable|in:efectivo,yape_plin,transferencia',
            'notas'       => 'nullable|string|max:500',
        ]);

        $gastoHotel->update($request->only('nombre', 'categoria', 'monto', 'metodo_pago', 'notas'));

        return redirect()->route('gastos-hotel.index')->with('success', 'Gasto actualizado.');
    }

    public function destroy(GastoHotel $gastoHotel)
    {
        abort_unless($gastoHotel->empresa_id === Auth::user()->empresa_id, 403);
        $gastoHotel->delete();

        return redirect()->route('gastos-hotel.index')->with('success', 'Gasto eliminado.');
    }
}
