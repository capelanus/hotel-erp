<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\ReservaTaxista;
use App\Models\Taxista;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaxistaPortalController extends Controller
{
    private function resolverTaxista(string $token): Taxista
    {
        return Taxista::where('token', $token)->firstOrFail();
    }

    public function portal(string $token)
    {
        $taxista = $this->resolverTaxista($token);

        // Habitaciones disponibles agrupadas por tipo
        $disponibles = Habitacion::where('empresa_id', $taxista->empresa_id)
            ->where('estado', 'disponible')
            ->get()
            ->groupBy('tipo');

        // Todos los tipos del hotel (para mostrar ocupadas también)
        $todosTipos = Habitacion::where('empresa_id', $taxista->empresa_id)
            ->select('tipo', 'precio_taxi', 'comision_taxi', 'precio_taxi_segunda')
            ->get()
            ->groupBy('tipo')
            ->map(function ($habs) use ($disponibles) {
                $tipo = $habs->first()->tipo;
                return [
                    'tipo'               => $tipo,
                    'precio_taxi'        => $habs->first()->precio_taxi ?? $habs->first()->precio_noche,
                    'comision_taxi'      => $habs->first()->comision_taxi,
                    'precio_segunda'     => $habs->first()->precio_taxi_segunda,
                    'disponibles'        => $disponibles->get($tipo, collect())->count(),
                ];
            })
            ->sortByDesc('disponibles')
            ->values();

        // Reservas recientes del taxista (últimas 5)
        $misReservas = ReservaTaxista::where('taxista_id', $taxista->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $tipoLabels = [
            'estandar'              => 'Estándar',
            'doble_2_1'             => 'Doble 2+1',
            'doble_2_2'             => 'Doble 2+2',
            // Denominaciones anteriores: solo para datos históricos
            'matrimonial_estandar'  => 'Matrimonial Estándar',
            'matrimonial_superior'  => 'Matrimonial Superior',
            'queen'                 => 'Queen',
            'king'                  => 'King',
            'doble'                 => 'Doble',
        ];

        return view('taxistas.portal', compact('taxista', 'todosTipos', 'misReservas', 'tipoLabels'));
    }

    public function reservar(Request $request, string $token)
    {
        $taxista = $this->resolverTaxista($token);

        $request->validate([
            'habitacion_tipo'  => 'required|string|max:60',
            'num_huespedes'    => 'required|integer|min:1|max:6',
            'notas'            => 'nullable|string|max:300',
        ], [
            'habitacion_tipo.required' => 'Selecciona un tipo de habitación.',
            'num_huespedes.required'   => 'Indica el número de huéspedes.',
        ]);

        // Verificar que el tipo existe y tiene disponibilidad
        $hayDisponible = Habitacion::where('empresa_id', $taxista->empresa_id)
            ->where('tipo', $request->habitacion_tipo)
            ->where('estado', 'disponible')
            ->exists();

        if (!$hayDisponible) {
            return back()->with('sin_disponibilidad', true);
        }

        ReservaTaxista::create([
            'empresa_id'      => $taxista->empresa_id,
            'taxista_id'      => $taxista->id,
            'habitacion_tipo' => $request->habitacion_tipo,
            'num_huespedes'   => $request->num_huespedes,
            'notas'           => $request->notas,
            'estado'          => 'pendiente',
        ]);

        return redirect()
            ->route('taxistas.portal', $token)
            ->with('reserva_ok', true);
    }

    // ── Admin: gestión de solicitudes ─────────────────────────────────────
    public function solicitudes()
    {
        $empresaId = Auth::user()->empresa_id;

        $pendientes = ReservaTaxista::where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->with('taxista')
            ->orderByDesc('created_at')
            ->get();

        $recientes = ReservaTaxista::where('empresa_id', $empresaId)
            ->whereIn('estado', ['confirmada', 'cancelada'])
            ->with('taxista')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('taxistas.solicitudes', compact('pendientes', 'recientes'));
    }

    public function confirmar(ReservaTaxista $reservaTaxista)
    {
        abort_if($reservaTaxista->empresa_id !== Auth::user()->empresa_id, 403);
        $reservaTaxista->update(['estado' => 'confirmada']);
        return back()->with('success', 'Solicitud confirmada.');
    }

    public function cancelar(ReservaTaxista $reservaTaxista)
    {
        abort_if($reservaTaxista->empresa_id !== Auth::user()->empresa_id, 403);
        $reservaTaxista->update(['estado' => 'cancelada']);
        return back()->with('success', 'Solicitud cancelada.');
    }
}
