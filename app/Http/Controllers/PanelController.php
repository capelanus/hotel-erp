<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Pago;
use App\Models\Venta;
use App\Models\Gasto;
use App\Models\GastoHotel;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Services\PanelMetricas;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    private const EMPRESA = 1;

    public function __construct(private PanelMetricas $metricas)
    {
    }

    public function index(Request $request)
    {
        // Mes seleccionado (YYYY-MM); por defecto el mes actual.
        $mesParam = $request->query('mes');
        try {
            $mes = $mesParam
                ? Carbon::createFromFormat('Y-m', $mesParam)->startOfMonth()
                : Carbon::now()->startOfMonth();
        } catch (\Throwable $e) {
            $mes = Carbon::now()->startOfMonth();
        }

        /* Un mes en curso se compara contra el mismo rango del mes anterior
           (del 1 al 12 contra el 1 al 12): comparar 12 días contra 30 hacía
           que el panel mostrara siempre una caída que no existía. */
        $rangos     = $this->metricas->rangos($mes);
        $inicio     = $rangos['inicio'];
        $fin        = $rangos['fin'];
        $inicioPrev = $rangos['inicio_prev'];
        $finPrev    = $rangos['fin_prev'];

        $numHabitaciones = Habitacion::where('empresa_id', self::EMPRESA)->count();

        $actual   = $this->metricas->resumen($inicio, $fin, $rangos['dias'], $numHabitaciones);
        $anterior = $this->metricas->resumen($inicioPrev, $finPrev, $rangos['dias_prev'], $numHabitaciones);

        // Fase 5: canal, KPIs de reservas y calidad de datos
        $porCanal     = $this->metricas->porCanal($inicio, $fin);
        $kpisReservas = $this->metricas->kpisReservas($inicio, $fin);
        $incompletos  = $this->metricas->registrosIncompletos($inicio, $fin);

        $etiquetaRango = $rangos['parcial']
            ? 'del 1 al ' . $rangos['dias'] . ' · se compara contra el 1–' . $rangos['dias_prev'] . ' del mes anterior'
            : 'mes completo · se compara contra los primeros ' . $rangos['dias_prev'] . ' días del mes anterior';

        // ── Datos para gráficos (solo mes actual) ──

        // Ingresos por día
        $pagos = Pago::whereBetween('created_at', [$inicio, $fin])
            ->get(['metodo_pago', 'monto', 'recepcionista_id', 'estancia_id', 'created_at']);
        $ventas = Venta::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['metodo_pago', 'total', 'created_at']);

        $diasEnMes = $rangos['dias'];
        $ingresosPorDia = [];
        for ($d = 1; $d <= $diasEnMes; $d++) {
            $ingresosPorDia[$d] = ['hotel' => 0.0, 'tienda' => 0.0];
        }
        foreach ($pagos as $p) {
            $ingresosPorDia[(int) Carbon::parse($p->created_at)->day]['hotel'] += (float) $p->monto;
        }
        foreach ($ventas as $v) {
            $ingresosPorDia[(int) Carbon::parse($v->created_at)->day]['tienda'] += (float) $v->total;
        }

        // Ingresos por método de pago (hotel + tienda)
        $metodos = ['efectivo' => 0.0, 'yape_plin' => 0.0, 'pos' => 0.0];
        foreach ($pagos as $p) {
            $m = $p->metodo_pago ?: 'efectivo';
            $metodos[$m] = ($metodos[$m] ?? 0) + (float) $p->monto;
        }
        foreach ($ventas as $v) {
            $m = $v->metodo_pago ?: 'efectivo';
            $metodos[$m] = ($metodos[$m] ?? 0) + (float) $v->total;
        }

        // Ingresos por tipo de habitación (desde los pagos → estancia → habitación)
        $pagosTipo = Pago::with('estancia.habitacion:id,tipo')
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'estancia_id', 'monto', 'created_at']);
        $porTipo = [];
        foreach ($pagosTipo as $p) {
            $tipo = $p->estancia?->habitacion?->tipo ?? 'sin_definir';
            $porTipo[$tipo] = ($porTipo[$tipo] ?? 0) + (float) $p->monto;
        }
        arsort($porTipo);

        // Gastos por categoría (operativos + hotel), con etiquetas legibles
        $gastosCat = [];
        $gastosOp = Gasto::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['categoria', 'monto']);
        foreach ($gastosOp as $g) {
            $label = Gasto::$categorias[$g->categoria] ?? ucfirst($g->categoria ?? 'Otros');
            $gastosCat[$label] = ($gastosCat[$label] ?? 0) + (float) $g->monto;
        }
        $gastosHotelCol = GastoHotel::where('empresa_id', self::EMPRESA)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['categoria', 'monto']);
        foreach ($gastosHotelCol as $g) {
            $label = GastoHotel::$categorias[$g->categoria] ?? ucfirst($g->categoria ?? 'Otro');
            $gastosCat[$label] = ($gastosCat[$label] ?? 0) + (float) $g->monto;
        }
        arsort($gastosCat);

        // Ranking de recepcionistas por ingreso hotel cobrado
        $porRecep = [];
        foreach ($pagos as $p) {
            if (!$p->recepcionista_id) continue;
            $porRecep[$p->recepcionista_id] = ($porRecep[$p->recepcionista_id] ?? 0) + (float) $p->monto;
        }
        arsort($porRecep);
        $nombresRecep = Usuario::whereIn('id', array_keys($porRecep))->pluck('nombre', 'id');
        $ranking = [];
        foreach ($porRecep as $id => $monto) {
            $ranking[] = ['nombre' => $nombresRecep[$id] ?? '—', 'monto' => $monto];
        }

        // Reservas web recibidas en el mes
        $reservasWeb = Reserva::where('empresa_id', self::EMPRESA)
            ->where('origen', 'web')
            ->whereBetween('created_at', [$inicio, $fin])
            ->count();

        // Etiquetas legibles de tipos de habitación
        $tiposLabel = [
            'estandar'             => 'Estándar',
            'doble_2_1'            => 'Doble 2+1',
            'doble_2_2'            => 'Doble 2+2',
            'sin_definir'          => 'Sin definir',
            // Denominaciones anteriores: solo para datos históricos
            'matrimonial_estandar' => 'Matrimonial Estándar',
            'matrimonial_superior' => 'Matrimonial Superior',
            'queen'                => 'Queen',
            'king'                 => 'King',
            'doble'                => 'Doble',
        ];

        // Ocupación (serie diaria, día de la semana, por tipo) y comparación con otros meses
        $ocupacion = $this->metricas->ocupacion($rangos, $numHabitaciones);
        $meses     = $this->metricas->serieMensual($inicio, 12, $numHabitaciones);
        $estadia   = [
            'actual'   => $this->metricas->estadiaPromedio($inicio, $fin),
            'anterior' => $this->metricas->estadiaPromedio($inicioPrev, $finPrev),
        ];
        // Mismo mes del año pasado (mismo rango de días), si hay datos.
        $inicioAnio = $inicio->copy()->subYear();
        $finAnio    = $inicioAnio->copy()->addDays($rangos['dias'] - 1)->endOfDay();
        $anioPasado = $this->metricas->resumen($inicioAnio, $finAnio, $rangos['dias'], $numHabitaciones);
        if ($anioPasado['ingresos'] == 0 && $anioPasado['room_nights'] == 0) {
            $anioPasado = null;
        }
        $tiposLabel['ventana_calle'] = 'Estándar con ventana a la calle';

        // Tendencias (canales y reservas mes a mes), huéspedes y cuadre de caja
        $tendencias = $this->metricas->tendencias($meses);
        $huespedes  = [
            'actual'   => $this->metricas->huespedes($inicio, $fin),
            'anterior' => $this->metricas->huespedes($inicioPrev, $finPrev),
        ];
        $cuadres = $this->metricas->cuadresDeCaja($inicio, $fin);

        // Navegación de meses
        $mesActual  = $inicio->format('Y-m');
        $mesAnterior = $inicio->copy()->subMonthNoOverflow()->format('Y-m');
        $mesSiguiente = $inicio->copy()->addMonthNoOverflow()->format('Y-m');
        $esMesActual = $rangos['parcial'];
        $tituloMes = ucfirst($inicio->locale('es')->isoFormat('MMMM [de] YYYY'));

        return view('panel.index', compact(
            'actual', 'anterior',
            'ingresosPorDia', 'diasEnMes',
            'metodos', 'porTipo', 'gastosCat', 'ranking',
            'reservasWeb', 'tiposLabel', 'numHabitaciones',
            'mesActual', 'mesAnterior', 'mesSiguiente', 'esMesActual', 'tituloMes',
            'porCanal', 'kpisReservas', 'incompletos', 'etiquetaRango', 'rangos',
            'ocupacion', 'meses', 'estadia', 'anioPasado', 'tendencias', 'huespedes', 'cuadres'
        ));
    }
}
