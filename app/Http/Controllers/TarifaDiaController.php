<?php

namespace App\Http\Controllers;

use App\Services\TarifaDiaria;
use App\Services\TarifarioService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Precios por día desde el calendario (temporadas). Cambiar precios es una
 * decisión de gestión: solo administrador y empleado, igual que el precio de
 * las habitaciones. Recepción los ve y los usa al cotizar, pero no los edita.
 */
class TarifaDiaController extends Controller
{
    public function __construct(private TarifaDiaria $tarifas, private TarifarioService $tarifario)
    {
    }

    /** Un día de un tipo. Precio vacío = vuelve a la tarifa base. */
    public function dia(Request $request)
    {
        $this->soloGestion();

        $data = $request->validate([
            'tipo'   => ['required', Rule::in(array_keys($this->tarifario->tiposMeta))],
            'fecha'  => 'required|date|after_or_equal:today',
            'precio' => 'nullable|numeric|min:' . TarifaDiaria::PRECIO_MIN . '|max:' . TarifaDiaria::PRECIO_MAX,
        ], $this->mensajes());

        $fecha  = Carbon::parse($data['fecha'])->startOfDay();
        $precio = isset($data['precio']) ? (float) $data['precio'] : null;

        $this->tarifas->fijar($data['tipo'], $fecha, $precio, Auth::user());

        return response()->json([
            'tipo'      => $data['tipo'],
            'fecha'     => $fecha->toDateString(),
            'precio'    => $precio ?? $this->precioBase($data['tipo']),
            'temporada' => $precio !== null,
        ]);
    }

    /** Un rango de fechas, uno o varios tipos, opcionalmente solo ciertos días de la semana. */
    public function bloque(Request $request)
    {
        $this->soloGestion();

        $data = $request->validate([
            'tipos'   => 'required|array|min:1',
            'tipos.*' => ['required', Rule::in(array_keys($this->tarifario->tiposMeta))],
            'desde'   => 'required|date|after_or_equal:today',
            'hasta'   => 'required|date|after_or_equal:desde',
            'dias'    => 'nullable|array',
            'dias.*'  => 'integer|between:0,6',
            'precio'  => 'nullable|numeric|min:' . TarifaDiaria::PRECIO_MIN . '|max:' . TarifaDiaria::PRECIO_MAX,
        ], $this->mensajes());

        $desde = Carbon::parse($data['desde'])->startOfDay();
        $hasta = Carbon::parse($data['hasta'])->startOfDay();

        if ($desde->diffInDays($hasta) >= TarifaDiaria::BLOQUE_MAX_DIAS) {
            return response()->json([
                'message' => 'Un bloque no puede pasar de un año. Revisa las fechas.',
                'errors'  => ['hasta' => ['Un bloque no puede pasar de un año.']],
            ], 422);
        }

        $dias = isset($data['dias']) && $data['dias'] !== []
            ? array_values(array_unique(array_map('intval', $data['dias'])))
            : null;

        $n = $this->tarifas->fijarBloque(
            array_values(array_unique($data['tipos'])), $desde, $hasta, $dias,
            isset($data['precio']) ? (float) $data['precio'] : null,
            Auth::user()
        );

        return response()->json(['dias' => $n]);
    }

    /**
     * Total de una estadía con la tarifa de recepción y las temporadas, para
     * que el formulario de reservas proponga el precio correcto.
     */
    public function cotizar(Request $request)
    {
        $data = $request->validate([
            'tipo'    => ['required', Rule::in(array_keys($this->tarifario->tiposMeta))],
            'llegada' => 'required|date',
            'noches'  => 'required|integer|min:1|max:60',
        ]);

        $habs     = $this->tarifario->habitacionesVendibles()->where('tipo', $data['tipo']);
        $noche    = (float) ($habs->min('precio_noche') ?? 0);
        $primera  = $habs->whereNotNull('precio_primera_noche')->min('precio_primera_noche');

        return response()->json($this->tarifas->cotizar(
            $data['tipo'], Carbon::parse($data['llegada']), (int) $data['noches'],
            $noche, $primera !== null ? (float) $primera : null
        ) + ['precio_noche' => $noche, 'precio_primera' => $primera !== null ? (float) $primera : null]);
    }

    private function precioBase(string $tipo): ?float
    {
        $min = $this->tarifario->habitacionesVendibles()->where('tipo', $tipo)->min('precio_noche');

        return $min !== null ? (float) $min : null;
    }

    private function soloGestion(): void
    {
        abort_unless(in_array(Auth::user()?->rol, ['admin', 'empleado'], true), 403,
            'Solo administración puede cambiar precios.');
    }

    private function mensajes(): array
    {
        return [
            'fecha.after_or_equal' => 'No se puede cambiar el precio de un día que ya pasó.',
            'desde.after_or_equal' => 'No se puede cambiar el precio de días que ya pasaron.',
            'precio.min'           => 'El precio tiene que ser de al menos S/ ' . TarifaDiaria::PRECIO_MIN . '.',
            'precio.max'           => 'Ese precio parece un error: el máximo es S/ ' . TarifaDiaria::PRECIO_MAX . '.',
        ];
    }
}
