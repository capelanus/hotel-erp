<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\IngresoCaja;
use App\Models\Historial;
use App\Models\Turno;
use App\Models\Estancia;
use App\Models\Taxista;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class GastoController extends Controller
{
    public function index()
    {
        $usuario = Auth::user();
        $esAdmin = $usuario->rol === 'admin';

        $turno = Turno::where('usuario_id', $usuario->id)
            ->where('estado', 'abierto')
            ->whereNull('fin_turno')
            ->latest('inicio_turno')
            ->first();

        $diaHoteleroInicio = (Carbon::now()->hour >= 7)
            ? Carbon::today()->setTime(7, 0)
            : Carbon::yesterday()->setTime(7, 0);
        $diaHoteleroFin = $diaHoteleroInicio->copy()->addDay();

        if ($esAdmin) {
            $gastos = Gasto::with(['taxista', 'usuario'])
                ->where('empresa_id', $usuario->empresa_id)
                ->whereBetween('created_at', [$diaHoteleroInicio, $diaHoteleroFin])
                ->orderBy('created_at')
                ->get();

            $checkins = Estancia::with(['cliente', 'habitacion'])
                ->where('empresa_id', $usuario->empresa_id)
                ->whereBetween('created_at', [$diaHoteleroInicio, $diaHoteleroFin])
                ->orderBy('created_at')
                ->get();
        } else {
            $desde = $turno ? Carbon::parse($turno->inicio_turno) : $diaHoteleroInicio;

            $gastos = Gasto::with('taxista')
                ->where('usuario_id', $usuario->id)
                ->whereBetween('created_at', [$desde, now()])
                ->orderBy('created_at')
                ->get();

            $checkins = Estancia::with(['cliente', 'habitacion'])
                ->where('recepcionista_id', $usuario->id)
                ->whereBetween('created_at', [$desde, now()])
                ->orderBy('created_at')
                ->get();
        }

        $gastosTotal = $gastos->sum('monto');
        $categorias = Gasto::$categorias;
        $taxistas = Taxista::where('empresa_id', $usuario->empresa_id)
            ->orderBy('nombre')->get();

        // Ingresos de caja del turno (o del día si admin)
        if ($esAdmin) {
            $ingresosCaja = IngresoCaja::with('usuario')
                ->where('empresa_id', $usuario->empresa_id)
                ->whereBetween('created_at', [$diaHoteleroInicio, $diaHoteleroFin])
                ->orderBy('created_at')
                ->get();
        } else {
            $desde = $turno ? Carbon::parse($turno->inicio_turno) : $diaHoteleroInicio;
            $ingresosCaja = IngresoCaja::where('usuario_id', $usuario->id)
                ->whereBetween('created_at', [$desde, now()])
                ->orderBy('created_at')
                ->get();
        }
        $ingresosTotal = $ingresosCaja->sum('monto');

        // Efectivo entregado a administración: del turno (o del día si admin).
        $entregas = Gasto::entregas()->with(['usuario', 'recibidoPor'])
            ->where('empresa_id', $usuario->empresa_id)
            ->when(! $esAdmin, fn ($q) => $q->where('usuario_id', $usuario->id)
                ->where('created_at', '>=', $turno ? Carbon::parse($turno->inicio_turno) : $diaHoteleroInicio))
            ->when($esAdmin, fn ($q) => $q->whereBetween('created_at', [$diaHoteleroInicio, $diaHoteleroFin]))
            ->orderBy('created_at')
            ->get();
        $entregasTotal = (float) $entregas->sum('monto');
        // Quién puede recibir el efectivo: administración.
        $receptores = Usuario::where('empresa_id', $usuario->empresa_id)
            ->whereIn('rol', ['admin', 'empleado'])
            ->orderBy('nombre')->get();

        /* Si administración registra la entrega, el efectivo sale de la caja
           del recepcionista de turno: se anota a su nombre para que su cierre
           lo descuente. Por defecto, el turno de recepción abierto. */
        $cajas = collect();
        $cajaPorDefecto = null;
        if ($esAdmin) {
            $cajas = Usuario::where('empresa_id', $usuario->empresa_id)
                ->whereIn('rol', ['recepcionista', 'empleado'])
                ->orderBy('nombre')->get();
            $cajaPorDefecto = Turno::where('estado', 'abierto')->whereNull('fin_turno')
                ->whereHas('usuario', fn ($q) => $q->whereIn('rol', ['recepcionista', 'empleado']))
                ->latest('inicio_turno')->value('usuario_id');
        }

        return view('gastos.index', compact('gastos', 'gastosTotal', 'categorias', 'taxistas', 'checkins', 'esAdmin', 'turno', 'diaHoteleroInicio', 'diaHoteleroFin', 'ingresosCaja', 'ingresosTotal', 'entregas', 'entregasTotal', 'receptores', 'cajas', 'cajaPorDefecto'));
    }

    public function store(Request $request)
    {
        $esAdmin = Auth::user()->rol === 'admin';

        $reglas = [
            'categoria'   => 'required|string',
            'descripcion' => 'nullable|string|max:200',
            'monto'       => 'required|numeric|min:0.01',
            'taxista_id'  => 'nullable|exists:taxistas,id',
            'metodo_pago' => 'nullable|string|in:' . implode(',', array_keys(Gasto::METODOS)),
        ];
        if ($esAdmin) {
            $reglas['fecha'] = 'nullable|date|before_or_equal:today';
        }
        $request->validate($reglas);

        $fecha = $esAdmin && $request->filled('fecha')
            ? \Carbon\Carbon::parse($request->fecha)
            : \Carbon\Carbon::today();

        $esPasado = $fecha->toDateString() !== \Carbon\Carbon::today()->toDateString();

        $gasto = Gasto::create([
            'empresa_id'  => 1,
            'usuario_id'  => Auth::id(),
            'taxista_id'  => $request->categoria === 'comision_taxi' ? $request->taxista_id : null,
            'categoria'   => $request->categoria,
            'descripcion' => $request->descripcion,
            'monto'       => $request->monto,
            // Solo lo pagado en efectivo sale del cajón en el cierre de turno.
            'metodo_pago' => $request->input('metodo_pago') ?: 'efectivo',
            'fecha'       => $fecha->toDateString(),
        ]);

        // Si admin lo asocia a un día pasado, alinear created_at para que aparezca
        // en los reportes de turno y de día (que consultan por created_at).
        if ($esPasado) {
            $gasto->created_at = $fecha->copy()->setTime(12, 0, 0);
            $gasto->save();
        }

        Historial::log('gasto', $request->categoria . ' — S/ ' . number_format($request->monto, 2) . ($request->descripcion ? ' (' . $request->descripcion . ')' : '') . ($esPasado ? ' · ' . $fecha->format('d/m/Y') : ''), 'Gasto', $gasto->id);

        return back()->with('success', 'Gasto registrado' . ($esPasado ? ' para ' . $fecha->format('d/m/Y') : '') . '.');
    }

    /**
     * Recepción entrega efectivo del cajón a administración. Sale de la caja
     * (el cuadre lo descuenta) pero no es un gasto: no baja el ingreso neto.
     */
    public function entregar(Request $request)
    {
        $data = $request->validate([
            'monto'           => 'required|numeric|min:0.01',
            'recibido_por_id' => 'required|exists:usuarios,id',
            'nota'            => 'nullable|string|max:150',
            'caja_de_id'      => 'nullable|exists:usuarios,id',
        ], [
            'recibido_por_id.required' => 'Indica quién recibe el efectivo.',
        ]);

        $receptor = Usuario::findOrFail($data['recibido_por_id']);

        // De qué caja sale: la propia, o (si registra un admin) la del recepcionista elegido.
        $esAdmin = Auth::user()->rol === 'admin';
        $cajaDe  = $esAdmin && filled($data['caja_de_id'] ?? null) ? Usuario::find($data['caja_de_id']) : Auth::user();

        $entrega = Gasto::create([
            'empresa_id'      => Auth::user()->empresa_id ?? 1,
            'usuario_id'      => $cajaDe->id,
            'recibido_por_id' => $receptor->id,
            'categoria'       => Gasto::ENTREGA,
            'descripcion'     => 'Entregado a ' . $receptor->nombre . (filled($data['nota'] ?? null) ? ' · ' . $data['nota'] : ''),
            'monto'           => $data['monto'],
            'metodo_pago'     => 'efectivo',
            'fecha'           => Carbon::today()->toDateString(),
        ]);

        Historial::log('efectivo_entregado',
            ($cajaDe->id === Auth::id()
                ? Auth::user()->nombre . ' entregó'
                : 'Salieron de la caja de ' . $cajaDe->nombre)
            . ' S/ ' . number_format((float) $data['monto'], 2) . ' en efectivo a ' . $receptor->nombre
            . (filled($data['nota'] ?? null) ? ' (' . $data['nota'] . ')' : '')
            . ($cajaDe->id === Auth::id() ? '' : ' · registró ' . Auth::user()->nombre),
            'Gasto', $entrega->id);

        return back()->with('success', 'Entrega de S/ ' . number_format((float) $data['monto'], 2) . ' a ' . $receptor->nombre . ' registrada.');
    }

    public function destroy(Gasto $gasto)
    {
        if ($gasto->usuario_id !== Auth::id() && Auth::user()->rol !== 'admin') {
            abort(403);
        }
        Historial::log($gasto->esEntrega() ? 'efectivo_entregado_eliminado' : 'gasto_eliminado',
            $gasto->categoria . ' — S/ ' . number_format($gasto->monto, 2) . ($gasto->descripcion ? ' (' . $gasto->descripcion . ')' : ''),
            'Gasto', $gasto->id);
        $gasto->delete();
        return back()->with('success', $gasto->esEntrega() ? 'Entrega de efectivo eliminada.' : 'Gasto eliminado.');
    }
}
