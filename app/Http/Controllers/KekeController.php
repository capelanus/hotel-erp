<?php

namespace App\Http\Controllers;

use App\Models\Keke;
use App\Models\KekeVenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KekeController extends Controller
{
    public function index()
    {
        $empresaId = Auth::user()->empresa_id;

        $activos = Keke::where('empresa_id', $empresaId)
            ->where('estado', 'activo')
            ->withCount(['ventas'])
            ->with(['ventas' => fn($q) => $q->latest()->limit(20)])
            ->latest()
            ->get()
            ->map(function ($k) {
                $k->_vendidas = (int) $k->ventas->sum('tajadas');
                return $k;
            });

        $cerrados = Keke::where('empresa_id', $empresaId)
            ->where('estado', 'cerrado')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($k) {
                $k->_vendidas = (int) KekeVenta::where('keke_id', $k->id)->sum('tajadas');
                return $k;
            });

        return view('kekes.index', compact('activos', 'cerrados'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'        => 'required|string|max:80',
            'total_tajadas' => 'required|integer|min:1|max:100',
            'precio_tajada' => 'required|numeric|min:0',
            'notas'         => 'nullable|string|max:255',
        ]);

        Keke::create([
            'empresa_id'    => Auth::user()->empresa_id,
            'nombre'        => $request->nombre,
            'total_tajadas' => $request->total_tajadas,
            'precio_tajada' => $request->precio_tajada,
            'notas'         => $request->notas,
        ]);

        return redirect()->route('ventas.index', ['tab' => 'queques'])->with('success', "Queque \"{$request->nombre}\" registrado con {$request->total_tajadas} tajadas.");
    }

    public function vender(Request $request, Keke $keke)
    {
        abort_if($keke->empresa_id !== Auth::user()->empresa_id, 403);
        abort_if($keke->estado !== 'activo', 422);

        $request->validate(['tajadas' => 'required|integer|min:1|max:20']);

        $vendidas = (int) KekeVenta::where('keke_id', $keke->id)->sum('tajadas');
        $disponibles = $keke->total_tajadas - $vendidas;

        $n = min((int) $request->tajadas, $disponibles);
        if ($n <= 0) {
            return back()->with('error', 'No quedan tajadas disponibles.');
        }

        KekeVenta::create([
            'keke_id'   => $keke->id,
            'empresa_id' => Auth::user()->empresa_id,
            'tajadas'   => $n,
        ]);

        $nuevasVendidas = $vendidas + $n;
        if ($nuevasVendidas >= $keke->total_tajadas) {
            $keke->update(['estado' => 'cerrado']);
            return redirect()->route('ventas.index', ['tab' => 'queques'])->with('success', "¡Último pedazo vendido! El queque \"{$keke->nombre}\" se completó.");
        }

        $restantes = $keke->total_tajadas - $nuevasVendidas;
        return redirect()->route('ventas.index', ['tab' => 'queques'])->with('success', "Venta registrada: {$n} tajada(s). Quedan {$restantes}.");
    }

    public function cerrar(Keke $keke)
    {
        abort_if($keke->empresa_id !== Auth::user()->empresa_id, 403);
        $keke->update(['estado' => 'cerrado']);
        return redirect()->route('ventas.index', ['tab' => 'queques'])->with('success', "Queque \"{$keke->nombre}\" cerrado.");
    }
}
