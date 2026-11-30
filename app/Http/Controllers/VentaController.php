<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Venta;
use App\Models\DetalleVenta;
use App\Models\Habitacion;
use App\Models\Historial;
use App\Models\Keke;
use App\Models\KekeVenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VentaController extends Controller
{
    public function index()
    {
        $empresaId = Auth::user()->empresa_id;

        $productos    = Producto::where('empresa_id', $empresaId)->where('activo', true)->orderBy('orden')->orderBy('nombre')->get();
        $habitaciones = Habitacion::where('empresa_id', $empresaId)->orderBy('orden')->get();

        $kekesActivos = Keke::where('empresa_id', $empresaId)
            ->where('estado', 'activo')
            ->with(['ventas' => fn($q) => $q->latest()->limit(20)])
            ->latest()
            ->get()
            ->map(function ($k) {
                $k->_vendidas = (int) $k->ventas->sum('tajadas');
                return $k;
            });

        $kekesCerrados = Keke::where('empresa_id', $empresaId)
            ->where('estado', 'cerrado')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($k) {
                $k->_vendidas = (int) KekeVenta::where('keke_id', $k->id)->sum('tajadas');
                return $k;
            });

        return view('ventas.index', compact('productos', 'habitaciones', 'kekesActivos', 'kekesCerrados'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'items'        => 'required|array|min:1',
            'items.*.id'   => 'required|integer',
            'items.*.qty'  => 'required|integer|min:1',
            'habitacion_id' => 'nullable|exists:habitaciones,id',
            'metodo_pago'  => 'nullable|string',
        ]);

        $total = 0;
        $lineas = [];

        $productosVendidos = [];
        foreach ($request->items as $item) {
            $producto = Producto::find($item['id']);
            if (!$producto) continue;
            $subtotal = $producto->precio * $item['qty'];
            $total += $subtotal;
            $lineas[] = [
                'producto_id'     => $producto->id,
                'descripcion'     => $producto->nombre,
                'cantidad'        => $item['qty'],
                'precio_unitario' => $producto->precio,
            ];
            $productosVendidos[] = ['producto' => $producto, 'qty' => $item['qty']];
        }

        if (empty($lineas)) {
            return response()->json(['error' => 'Sin productos válidos'], 422);
        }

        $venta = Venta::create([
            'empresa_id'    => Auth::user()->empresa_id,
            'usuario_id'    => Auth::id(),
            'habitacion_id' => $request->habitacion_id ?: null,
            'fecha'         => now(),
            'total'         => $total,
            'metodo_pago'   => $request->metodo_pago ?: null,
        ]);

        foreach ($lineas as $linea) {
            DetalleVenta::create(array_merge(['venta_id' => $venta->id], $linea));
        }

        // Descontar stock
        foreach ($productosVendidos as $pv) {
            $pv['producto']->decrement('stock', $pv['qty']);
            if ($pv['producto']->stock < 0) {
                $pv['producto']->update(['stock' => 0]);
            }
        }

        $resumen = count($lineas) . ' producto(s), S/ ' . number_format($total, 2);
        Historial::log('venta', $resumen, 'Venta', $venta->id);

        return response()->json(['ok' => true, 'venta_id' => $venta->id, 'total' => $total]);
    }
}
