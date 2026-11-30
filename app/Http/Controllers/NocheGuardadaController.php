<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Estancia;
use App\Models\NocheGuardada;
use App\Rules\NombreDeHuesped;
use App\Services\NochesGuardadas;
use App\Support\Telefono;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Sección de noches guardadas: lo que el hotel le debe en estadías a huéspedes
 * que pagaron y no durmieron. Antes vivía como "reservas" con fecha en 2030.
 */
class NocheGuardadaController extends Controller
{
    public const TABS = [
        'disponibles' => 'Disponibles',
        'por_vencer'  => 'Por vencer',
        'usadas'      => 'Usadas',
        'cerradas'    => 'Vencidas y anuladas',
        'todas'       => 'Todas',
    ];

    public function __construct(private NochesGuardadas $servicio)
    {
    }

    public function index(Request $request)
    {
        $tab   = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'disponibles';
        $busca = trim((string) $request->query('q', ''));

        $noches = $this->servicio->listado($tab, $busca)
            ->paginate(25)
            ->withQueryString();

        return view('noches-guardadas.index', [
            'noches'      => $noches,
            'tab'         => $tab,
            'tabs'        => self::TABS,
            'busca'       => $busca,
            'contadores'  => $this->servicio->contadores(),
            'diasMaximos' => NocheGuardada::DIAS_MAXIMOS,
        ]);
    }

    /** Alta manual: casos que no salen de un check-out (compensaciones, Booking). */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre_huesped'    => ['required', 'string', 'max:200', new NombreDeHuesped()],
            'telefono_huesped'  => ['nullable', 'string', 'max:30'],
            'documento_huesped' => ['nullable', 'string', 'max:30'],
            'noches'            => ['required', 'integer', 'min:1', 'max:30'],
            'monto'             => ['required', 'numeric', 'min:1'],
            'motivo'            => ['required', 'string', 'min:5', 'max:200'],
            'dias_validez'      => ['required', 'integer', 'min:1', 'max:' . NocheGuardada::DIAS_MAXIMOS],
        ], [
            'monto.min'          => 'Indica cuánto dinero representa la noche guardada.',
            'motivo.required'    => 'Escribe por qué se le guarda la noche.',
            'dias_validez.max'   => 'El máximo de vigencia es ' . NocheGuardada::DIAS_MAXIMOS . ' días.',
        ]);

        if ($telefono = $datos['telefono_huesped'] ?? null) {
            if (! Telefono::esValido(Telefono::normalizar($telefono))) {
                return back()->withInput()->withErrors(['telefono_huesped' => 'Ese teléfono no parece válido.']);
            }
        }

        // Si el documento ya está en clientes, se engancha para que el
        // check-in la detecte solo.
        if ($doc = $datos['documento_huesped'] ?? null) {
            $datos['cliente_id'] = Cliente::where('empresa_id', Auth::user()->empresa_id)
                ->where('numero_documento', $doc)->value('id');
        }

        $noche = $this->servicio->crear($datos, Auth::user());

        return redirect()->route('noches-guardadas.index')
            ->with('success', 'Noche guardada registrada para ' . $noche->nombre_huesped
                . '. Válida hasta el ' . $noche->vence_at->format('d/m/Y') . '.');
    }

    /** Canje manual contra una estancia que ya está en curso. */
    public function usar(Request $request, NocheGuardada $noche)
    {
        $request->validate([
            'estancia_id' => ['required', 'integer', 'exists:estancias,id'],
        ]);

        $estancia = Estancia::where('empresa_id', Auth::user()->empresa_id)
            ->findOrFail($request->estancia_id);

        try {
            $this->servicio->usar($noche, $estancia, Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['noche' => $e->getMessage()]);
        }

        return back()->with('success', 'Noche guardada aplicada a la estancia de '
            . ($estancia->cliente?->nombre ?? 'el huésped') . '.');
    }

    public function anular(Request $request, NocheGuardada $noche)
    {
        $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:200'],
        ], [
            'motivo.required' => 'Escribe por qué se anula.',
            'motivo.min'      => 'Explica brevemente el motivo (mínimo 5 caracteres).',
        ]);

        try {
            $this->servicio->anular($noche, $request->motivo, Auth::user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['noche' => $e->getMessage()]);
        }

        return back()->with('success', 'Noche guardada anulada.');
    }

    /**
     * Créditos vigentes de un huésped, para que el formulario de check-in los
     * ofrezca mientras se teclea el documento o el nombre.
     */
    public function buscar(Request $request)
    {
        $noches = $this->servicio->paraHuesped(
            $request->query('documento'),
            $request->query('telefono'),
            $request->query('nombre')
        );

        return response()->json([
            'noches' => $noches->map(fn (NocheGuardada $n) => [
                'id'              => $n->id,
                'nombre'          => $n->nombre_huesped,
                'documento'       => $n->documento_huesped,
                'noches'          => (int) $n->noches,
                'monto'           => round((float) $n->monto, 2),
                'motivo'          => $n->motivo,
                'vence'           => $n->vence_at->format('d/m/Y'),
                'dias_restantes'  => $n->diasRestantes(),
            ])->values(),
        ]);
    }
}
