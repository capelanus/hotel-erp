<?php

namespace App\Http\Controllers;

use App\Models\LlegadaTransporte;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Registro de cómo llegó cada huésped desde el aeropuerto y qué pagó.
 *
 * El resumen de esta pantalla es el entregable: mediana, mínimo y máximo por
 * medio de transporte, con el número de casos. Se usa la MEDIANA y no la media
 * a propósito: un solo cobro abusivo de S/ 100 arrastra la media y da una
 * imagen falsa de lo que paga la gente normalmente.
 */
class LlegadaTransporteController extends Controller
{
    private const EMPRESA = 1;
    /** Muestra mínima antes de dar una cifra por publicable. */
    public const MUESTRA_MINIMA = 8;

    public function index(Request $request)
    {
        $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date']);

        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta) : Carbon::today();
        $desde = $request->filled('desde') ? Carbon::parse($request->desde) : $hasta->copy()->subDays(89);

        $llegadas = LlegadaTransporte::where('empresa_id', self::EMPRESA)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->orderByDesc('fecha')->orderByDesc('id')
            ->get();

        return view('llegadas.index', [
            'llegadas' => $llegadas->take(60),
            'total'    => $llegadas->count(),
            'resumen'  => $this->resumen($llegadas),
            'desde'    => $desde->toDateString(),
            'hasta'    => $hasta->toDateString(),
            'muestraMinima' => self::MUESTRA_MINIMA,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'fecha'  => 'required|date|before_or_equal:today',
            'hora'   => 'nullable|date_format:H:i',
            'medio'  => ['required', Rule::in(array_keys(LlegadaTransporte::MEDIOS))],
            'monto'  => 'nullable|numeric|min:0|max:1000',
            'origen' => 'nullable|string|max:40',
            'destino'=> 'nullable|string|max:40',
            'notas'  => 'nullable|string|max:300',
        ]);

        // Los campos opcionales que no se envían NO aparecen en el array
        // validado, así que hay que usar ?? y no solo ?: .
        LlegadaTransporte::create(array_merge($datos, [
            'empresa_id' => self::EMPRESA,
            'origen'     => $datos['origen'] ?? null ?: 'aeropuerto',
            'destino'    => $datos['destino'] ?? null ?: 'hostal',
            'created_by' => Auth::id(),
        ]));

        return back()->with('success', 'Anotado. Gracias: con esto se construye el dato.');
    }

    public function destroy(LlegadaTransporte $llegada)
    {
        $llegada->delete();

        return back()->with('success', 'Registro borrado.');
    }

    /**
     * Mediana, mínimo y máximo por medio, solo de los que pagaron algo.
     *
     * @return array<string, array{n:int, min:float, mediana:float, max:float, label:string}>
     */
    private function resumen($llegadas): array
    {
        $out = [];
        foreach ($llegadas->whereNotNull('monto')->where('monto', '>', 0)->groupBy('medio') as $medio => $grupo) {
            $montos = $grupo->pluck('monto')->map(fn ($m) => (float) $m)->sort()->values();
            $n = $montos->count();
            $mediana = $n % 2
                ? $montos[intdiv($n, 2)]
                : round(($montos[$n / 2 - 1] + $montos[$n / 2]) / 2, 2);

            $out[$medio] = [
                'label'   => LlegadaTransporte::MEDIOS[$medio] ?? $medio,
                'n'       => $n,
                'min'     => $montos->first(),
                'mediana' => $mediana,
                'max'     => $montos->last(),
            ];
        }
        // Los más usados primero: es lo que interesa publicar.
        uasort($out, fn ($a, $b) => $b['n'] <=> $a['n']);

        return $out;
    }
}
