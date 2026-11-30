<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function index()
    {
        $productos = Producto::where('empresa_id', 1)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $agotados  = $productos->filter(fn($p) => $p->stock <= 0)->count();
        $bajos     = $productos->filter(fn($p) => $p->stock > 0 && $p->stock <= $p->stock_minimo)->count();

        return view('inventario.index', compact('productos', 'agotados', 'bajos'));
    }

    public function ajustar(Request $request, Producto $producto)
    {
        $request->validate([
            'cantidad' => 'required|integer',
            'tipo'     => 'required|in:entrada,ajuste',
        ]);

        // Recepcionistas solo pueden agregar (entrada), no fijar stock
        if ($request->tipo === 'ajuste') {
            abort_unless(in_array(auth()->user()->rol, ['admin', 'empleado']), 403);
            $producto->update(['stock' => max(0, (int) $request->cantidad)]);
        } else {
            $nuevoStock = max(0, $producto->stock + (int) $request->cantidad);
            $producto->update(['stock' => $nuevoStock]);
        }

        return back()->with('success', "Stock de «{$producto->nombre}» actualizado.");
    }

    public function actualizarMinimo(Request $request, Producto $producto)
    {
        abort_unless(in_array(auth()->user()->rol, ['admin', 'empleado']), 403);
        $request->validate(['stock_minimo' => 'required|integer|min:0']);
        $producto->update(['stock_minimo' => $request->stock_minimo]);
        return back()->with('success', "Mínimo de «{$producto->nombre}» actualizado.");
    }
}
