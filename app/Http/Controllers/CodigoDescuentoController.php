<?php

namespace App\Http\Controllers;

use App\Models\CodigoDescuento;
use App\Services\CodigosDescuento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Administración de los códigos de descuento de un solo uso para la web. */
class CodigoDescuentoController extends Controller
{
    public function __construct(private CodigosDescuento $codigos)
    {
    }

    public function index(Request $request)
    {
        $filtro = $request->query('estado', 'todos');

        $codigos = CodigoDescuento::with(['reserva', 'creadoPor'])
            ->where('empresa_id', Auth::user()->empresa_id)
            ->latest('id')
            ->get();

        $conteo = $codigos->countBy(fn ($c) => $c->estado());
        if ($filtro !== 'todos') {
            $codigos = $codigos->filter(fn ($c) => $c->estado() === $filtro)->values();
        }

        return view('codigos-descuento.index', [
            'codigos' => $codigos,
            'conteo'  => $conteo,
            'filtro'  => $filtro,
            'nuevos'  => session('codigos_nuevos', []),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'porcentaje' => 'required|numeric|min:1|max:100',
            'cantidad'   => 'required|integer|min:1|max:50',
            'nota'       => 'nullable|string|max:150',
            'vence_el'   => 'nullable|date|after_or_equal:today',
        ], [
            'porcentaje.min' => 'El descuento va de 1 % a 100 %.',
            'porcentaje.max' => 'El descuento va de 1 % a 100 %.',
            'cantidad.max'   => 'Como máximo 50 códigos a la vez.',
            'vence_el.after_or_equal' => 'La fecha de vencimiento no puede ser pasada.',
        ]);

        $creados = $this->codigos->generar(
            round((float) $data['porcentaje'], 2),
            (int) $data['cantidad'],
            $data['nota'] ?? null,
            ! empty($data['vence_el']) ? Carbon::parse($data['vence_el']) : null,
            Auth::user()
        );

        return redirect()->route('codigos-descuento.index')
            ->with('success', $creados->count() === 1 ? 'Código creado.' : $creados->count() . ' códigos creados.')
            ->with('codigos_nuevos', $creados->pluck('codigo')->all());
    }

    public function anular(CodigoDescuento $codigo)
    {
        abort_unless($codigo->empresa_id === Auth::user()->empresa_id, 404);

        try {
            $this->codigos->anular($codigo, Auth::user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Código {$codigo->codigo} anulado.");
    }
}
