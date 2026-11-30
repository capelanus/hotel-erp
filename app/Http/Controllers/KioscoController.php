<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class KioscoController extends Controller
{
    const CACHE_KEY        = 'kiosco_estado';
    const CACHE_TTL        = 60 * 60 * 24;
    const AUTO_REVERT_SECS = 600;

    private function getEstado(): array
    {
        $estado = Cache::get(self::CACHE_KEY, [
            'tipo'                => 'tarifario',
            'set_at'              => 0,
            'precio_primera_noche' => null,
            'tipos_ocultos'       => [],
        ]);

        if ($estado['tipo'] !== 'tarifario' && (now()->timestamp - ($estado['set_at'] ?? 0)) > self::AUTO_REVERT_SECS) {
            $estado['tipo']   = 'tarifario';
            $estado['set_at'] = now()->timestamp;
            Cache::put(self::CACHE_KEY, $estado, self::CACHE_TTL);
        }

        return $estado;
    }

    public function index()
    {
        $estado       = $this->getEstado();
        $tipo         = $estado['tipo'];
        $setAt        = $estado['set_at'] ?? 0;
        $preciosCache = $estado['precios'] ?? [];

        if ($tipo === 'tarifario') {
            $tiposOcultos = $estado['tipos_ocultos'] ?? [];
            $ordenTipos   = $estado['orden_tipos']   ?? [];

            $tiposData = Habitacion::selectRaw('tipo, MIN(precio_noche) as precio_noche')
                ->groupBy('tipo')
                ->orderByRaw('MIN(orden)')
                ->get()
                ->filter(fn($t) => !in_array($t->tipo, $tiposOcultos))
                ->map(function ($t) use ($preciosCache) {
                    if (isset($preciosCache[$t->tipo]['precio_noche'])) {
                        $t->precio_noche = $preciosCache[$t->tipo]['precio_noche'];
                    }
                    return $t;
                })
                ->values();

            if (!empty($ordenTipos)) {
                $ordenIndex = array_flip($ordenTipos);
                $tiposData  = $tiposData->sort(fn($a, $b) =>
                    ($ordenIndex[$a->tipo] ?? 999) <=> ($ordenIndex[$b->tipo] ?? 999)
                )->values();
            }

            $precioDestacar = $estado['precio_primera_noche'] ?? null;

            return view('kiosco.tarifario', compact('tiposData', 'precioDestacar'));
        }

        $esNoche = now()->hour >= 19 || now()->hour < 7;

        $habitaciones = Habitacion::orderBy('orden')->orderBy('numero')->get()
            ->map(function ($h) use ($esNoche) {
                if ($esNoche && $h->precio_hora_noche) {
                    $h->precio_hora = $h->precio_hora_noche;
                }
                return $h;
            });

        $segundosRestantes = max(0, self::AUTO_REVERT_SECS - (now()->timestamp - $setAt));

        return view('kiosco.index', compact('habitaciones', 'tipo', 'segundosRestantes'));
    }

    public function estado()
    {
        $estado = $this->getEstado();
        return response()->json(['tipo' => $estado['tipo']]);
    }

    public function precios()
    {
        $estado       = $this->getEstado();
        $preciosCache = $estado['precios'] ?? [];

        $ordenTipos = $estado['orden_tipos'] ?? [];

        $tipos = Habitacion::selectRaw('tipo, MIN(precio_noche) as precio_noche, MIN(precio_taxi) as precio_taxi, MIN(comision_taxi) as comision_taxi, MIN(precio_taxi_segunda) as precio_taxi_segunda, MIN(precio_hora) as precio_hora, MIN(precio_hora_noche) as precio_hora_noche')
            ->groupBy('tipo')
            ->orderByRaw('MIN(orden)')
            ->get()
            ->map(function ($t) use ($preciosCache) {
                if (isset($preciosCache[$t->tipo])) {
                    $p = $preciosCache[$t->tipo];
                    if ($p['precio_noche']        !== null) $t->precio_noche        = $p['precio_noche'];
                    if ($p['precio_taxi']         !== null) $t->precio_taxi         = $p['precio_taxi'];
                    if ($p['precio_taxi_segunda'] !== null) $t->precio_taxi_segunda = $p['precio_taxi_segunda'];
                    if ($p['precio_hora']         !== null) $t->precio_hora         = $p['precio_hora'];
                    if (isset($p['precio_hora_noche']) && $p['precio_hora_noche'] !== null) $t->precio_hora_noche = $p['precio_hora_noche'];
                }
                return $t;
            });

        if (!empty($ordenTipos)) {
            $ordenIndex = array_flip($ordenTipos);
            $tipos = $tipos->sort(fn($a, $b) =>
                ($ordenIndex[$a->tipo] ?? 999) <=> ($ordenIndex[$b->tipo] ?? 999)
            )->values();
        }

        $tipoActivo         = $estado['tipo'];
        $setAt              = $estado['set_at'] ?? 0;
        $precioPrimeraNoche = $estado['precio_primera_noche'] ?? '';
        $tiposOcultos       = $estado['tipos_ocultos'] ?? [];
        $segundosRestantes  = $tipoActivo !== 'tarifario'
            ? max(0, self::AUTO_REVERT_SECS - (now()->timestamp - $setAt))
            : 0;

        return view('kiosco.precios', compact('tipos', 'tipoActivo', 'segundosRestantes', 'precioPrimeraNoche', 'tiposOcultos'));
    }

    public function guardarPrecios(Request $request)
    {
        $request->validate([
            'tipo_activo'                   => 'required|in:walkin,taxi,horas,tarifario',
            'precio_primera_noche'          => 'nullable|numeric|min:0',
            'precios'                       => 'required|array',
            'precios.*.precio_noche'        => 'nullable|numeric|min:0',
            'precios.*.precio_taxi'         => 'nullable|numeric|min:0',
            'precios.*.comision_taxi'       => 'nullable|numeric|min:0',
            'precios.*.precio_taxi_segunda' => 'nullable|numeric|min:0',
            'precios.*.precio_hora'         => 'nullable|numeric|min:0',
            'precios.*.precio_hora_noche'   => 'nullable|numeric|min:0',
        ]);

        // tipos_visibles son los checkboxes marcados; los no marcados van a ocultos
        $todosLosTipos  = array_keys($request->precios);
        $tiposVisibles  = $request->input('tipos_visibles', []);
        $tiposOcultos   = array_values(array_diff($todosLosTipos, $tiposVisibles));

        $preciosCache = [];
        foreach ($request->precios as $tipo => $precios) {
            $preciosCache[$tipo] = [
                'precio_noche'        => $precios['precio_noche']        ? (float) $precios['precio_noche']        : null,
                'precio_taxi'         => $precios['precio_taxi']         ? (float) $precios['precio_taxi']         : null,
                'precio_taxi_segunda' => $precios['precio_taxi_segunda'] ? (float) $precios['precio_taxi_segunda'] : null,
                'precio_hora'         => $precios['precio_hora']         ? (float) $precios['precio_hora']         : null,
                'precio_hora_noche'   => ($precios['precio_hora_noche'] ?? null) ? (float) $precios['precio_hora_noche'] : null,
            ];
            // comision_taxi persiste en DB (no en cache) para que el check-in la lea siempre
            Habitacion::where('tipo', $tipo)->update([
                'comision_taxi' => ($precios['comision_taxi'] ?? null) ? (float) $precios['comision_taxi'] : null,
            ]);
        }

        $estadoActual = Cache::get(self::CACHE_KEY, []);
        Cache::put(self::CACHE_KEY, array_merge($estadoActual, [
            'tipo'                 => $request->tipo_activo,
            'set_at'               => now()->timestamp,
            'precio_primera_noche' => $request->precio_primera_noche ?: null,
            'tipos_ocultos'        => $tiposOcultos,
            'precios'              => $preciosCache,
            'orden_tipos'          => $request->input('orden_tipos', []),
        ]), self::CACHE_TTL);

        return redirect()->route('kiosco.precios')->with('success', 'Kiosco actualizado.');
    }

    public function setTipo(Request $request)
    {
        $request->validate(['tipo' => 'required|in:walkin,taxi,horas,tarifario']);
        $estadoActual = Cache::get(self::CACHE_KEY, []);
        Cache::put(self::CACHE_KEY, array_merge($estadoActual, [
            'tipo'   => $request->tipo,
            'set_at' => now()->timestamp,
        ]), self::CACHE_TTL);
        return back()->with('success', $request->tipo === 'tarifario' ? 'Kiosco vuelto al tarifario.' : 'Tipo de ingreso activado en el kiosco.');
    }
}
