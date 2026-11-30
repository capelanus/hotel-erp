<?php

namespace App\Http\Controllers;

use App\Models\Taxista;
use App\Models\Empresa;
use App\Models\Gasto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaxistaController extends Controller
{
    public function index()
    {
        $taxistas = Taxista::where('empresa_id', Auth::user()->empresa_id)
            ->orderBy('nombre')
            ->withCount(['comisiones as total_comisiones' => fn($q) => $q->selectRaw('SUM(monto)')])
            ->get();

        return view('taxistas.index', compact('taxistas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'   => 'required|string|max:100',
            'dni'      => 'nullable|string|max:20',
            'placa'    => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:30',
            'yape'     => 'nullable|string|max:30',
        ]);

        Taxista::create([
            'empresa_id' => Auth::user()->empresa_id,
            'nombre'     => $request->nombre,
            'dni'        => $request->dni,
            'placa'      => $request->placa,
            'whatsapp'   => $request->whatsapp,
            'yape'       => $request->yape,
        ]);

        return redirect()->route('taxistas.index')->with('success', 'Taxista registrado.');
    }

    public function update(Request $request, Taxista $taxista)
    {
        abort_if($taxista->empresa_id !== Auth::user()->empresa_id, 403);

        $request->validate([
            'nombre'   => 'required|string|max:100',
            'dni'      => 'nullable|string|max:20',
            'placa'    => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:30',
            'yape'     => 'nullable|string|max:30',
        ]);

        $taxista->update($request->only('nombre', 'dni', 'placa', 'whatsapp', 'yape'));

        return redirect()->route('taxistas.index')->with('success', 'Taxista actualizado.');
    }

    public function destroy(Taxista $taxista)
    {
        abort_if($taxista->empresa_id !== Auth::user()->empresa_id, 403);
        $taxista->delete();
        return redirect()->route('taxistas.index')->with('success', 'Taxista eliminado.');
    }

    public function registroPublico(Empresa $empresa)
    {
        return view('taxistas.registro-publico', compact('empresa'));
    }

    public function guardarRegistroPublico(Request $request, Empresa $empresa)
    {
        $request->validate([
            'nombre'   => 'required|string|max:100',
            'dni'      => 'required|string|max:20',
            'placa'    => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:30',
            'yape'     => 'nullable|string|max:30',
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'dni.required'    => 'El DNI es obligatorio.',
        ]);

        $existente = Taxista::where('empresa_id', $empresa->id)
            ->where('dni', trim($request->dni))
            ->first();

        if ($existente) {
            return redirect()
                ->route('taxistas.registroPublico', $empresa)
                ->with('ya_registrado', $existente->nombre);
        }

        $nuevo = Taxista::create([
            'empresa_id' => $empresa->id,
            'nombre'     => trim($request->nombre),
            'dni'        => trim($request->dni),
            'placa'      => $request->placa ? strtoupper(trim($request->placa)) : null,
            'whatsapp'   => $request->whatsapp ? trim($request->whatsapp) : null,
            'yape'       => $request->yape     ? trim($request->yape)     : null,
        ]);

        return redirect()
            ->route('taxistas.registroPublico', $empresa)
            ->with('exito', true)
            ->with('portal_token', $nuevo->token);
    }

    public function comisiones(Taxista $taxista)
    {
        abort_if($taxista->empresa_id !== Auth::user()->empresa_id, 403);

        $comisiones = Gasto::with('usuario')
            ->where('taxista_id', $taxista->id)
            ->where('categoria', 'comision_taxi')
            ->orderByDesc('created_at')
            ->get();

        $total = $comisiones->sum('monto');

        return view('taxistas.comisiones', compact('taxista', 'comisiones', 'total'));
    }
}