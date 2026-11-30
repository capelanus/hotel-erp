<?php

namespace App\Http\Controllers;

use App\Models\CasaLlamaPago;
use App\Models\CasaLlamaReserva;
use App\Models\Historial;
use App\Services\BeneficioFacilitador;
use App\Services\CasaLlamaAgenda;
use App\Services\CasaLlamaMensajes;
use App\Support\Telefono;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sala de Eventos, el salón de eventos. La sala no se vende por la web: el cliente
 * escribe por WhatsApp y la administración del salón (rol casallama, o el
 * admin del hostal) la cotiza, la agenda y la cobra aquí.
 *
 * El personal del hostal solo ve qué días y a qué hora hay evento: ni
 * dinero ni contactos (ver indexHotel).
 */
class CasaLlamaController extends Controller
{
    private const EMPRESA = 1;
    private const DIAS    = 28;

    public function __construct(
        private CasaLlamaAgenda $agenda,
        private BeneficioFacilitador $beneficio,
        private CasaLlamaMensajes $mensajes,
    ) {
    }

    public function index(Request $request)
    {
        $request->validate(['desde' => 'nullable|date']);

        $hoy   = Carbon::today();
        $desde = $request->filled('desde')
            ? Carbon::parse($request->desde)->startOfDay()
            : $hoy->copy()->startOfWeek();

        $datos = $this->agenda->rango($desde, self::DIAS);

        if (! CasaLlamaReserva::administraCasaLlama(Auth::user())) {
            return $this->indexHotel($datos, $hoy, $desde);
        }

        // Lo que de verdad decide si el beneficio conviene: cuánta sala sobra.
        $mes = $this->agenda->ociosidad($hoy->copy()->subDays(29), $hoy);

        // Meses para el selector: dos hacia atrás y seis hacia delante.
        $meses = [];
        for ($i = -2; $i <= 6; $i++) {
            $m = $hoy->copy()->startOfMonth()->addMonths($i);
            $meses[] = [
                'valor' => $m->isSameMonth($hoy) ? $hoy->copy()->startOfWeek()->toDateString() : $m->toDateString(),
                'label' => ucfirst($m->locale('es')->isoFormat('MMMM YYYY')),
                'activo' => $desde->isSameMonth($m),
            ];
        }

        return view('casallama.index', $datos + [
            'hoy'       => $hoy->toDateString(),
            'desde'     => $desde,
            'hasta'     => $desde->copy()->addDays(self::DIAS - 1),
            'meses'     => $meses,
            'anterior'  => $desde->copy()->subDays(14)->toDateString(),
            'siguiente' => $desde->copy()->addDays(14)->toDateString(),
            'ociosidad' => $mes,
            'beneficioActivo' => $this->beneficio->activo(),
            'proximas'  => CasaLlamaReserva::where('empresa_id', self::EMPRESA)
                ->vivas()->whereDate('fecha', '>=', $hoy->toDateString())
                ->orderBy('fecha')->orderBy('hora_inicio')->limit(10)->get(),
        ]);
    }

    /**
     * Lo que ve recepción: los días con evento y su horario, para saber
     * cuándo va a haber gente en la sala. Sin importes ni datos del cliente.
     */
    private function indexHotel(array $datos, Carbon $hoy, Carbon $desde)
    {
        $dias = [];
        foreach ($datos['dias'] as $f => $d) {
            $dias[$f] = array_values(array_filter(array_map(fn ($r) => in_array($r['estado'], CasaLlamaReserva::ESTADOS_VIVOS, true)
                ? ['franja' => $r['franja'], 'titulo' => $r['titulo'], 'tipo' => $r['tipo'], 'estado' => $r['estado']]
                : null, $d['reservas'])));
        }

        return view('casallama.agenda-hotel', [
            'fechas'    => $datos['fechas'],
            'dias'      => $dias,
            'hoy'       => $hoy->toDateString(),
            'anterior'  => $desde->copy()->subDays(14)->toDateString(),
            'siguiente' => $desde->copy()->addDays(14)->toDateString(),
            'deHoy'     => $dias[$hoy->toDateString()] ?? [],
        ]);
    }

    public function create(Request $request)
    {
        // Desde el cotizador llegan los datos ya elegidos.
        $pre = $request->only(['fecha', 'hora_inicio', 'hora_fin', 'modalidad', 'personas', 'coffee_break', 'facilitador', 'telefono', 'titulo', 'tipo_evento']);

        return view('casallama.form', [
            'reserva'   => new CasaLlamaReserva(array_filter($pre) + ['estado' => CasaLlamaReserva::ESTADO_SOLICITADA]),
            'fecha'     => $request->query('fecha', Carbon::tomorrow()->toDateString()),
            'beneficio' => $this->beneficio,
            'pagos'     => collect(),
            'mensaje'   => null,
        ]);
    }

    /* ── Cotizador ───────────────────────────────────────────────── */

    public function cotizar(Request $request)
    {
        return view('casallama.cotizar', [
            'hoy'      => Carbon::today()->toDateString(),
            'whatsapp' => CasaLlamaMensajes::WHATSAPP,
        ]);
    }

    /** JSON para el cotizador: precio y texto de WhatsApp para esos datos. */
    public function cotizacion(Request $request)
    {
        $d = $request->validate([
            'fecha'        => 'required|date',
            'hora_inicio'  => 'required|date_format:H:i',
            'hora_fin'     => ['required', 'regex:/^(?:[01]\d|2[0-4]):[0-5]\d$/', 'after:hora_inicio'],
            'modalidad'    => ['required', Rule::in(array_keys(config('casallama.modalidades')))],
            'personas'     => 'nullable|integer|min:0|max:50',
            'coffee_break' => ['nullable', Rule::in(array_keys(config('casallama.coffee')))],
            'nombre'       => 'nullable|string|max:120',
        ]);

        $fecha  = Carbon::parse($d['fecha'])->startOfDay();
        $cuota  = $this->agenda->cotizar($fecha, $d['hora_inicio'], $d['hora_fin'], $d['modalidad'], 0.0,
                                         $d['coffee_break'] ?? null, (int) ($d['personas'] ?? 0));
        $choque = $this->agenda->solapada($fecha, $d['hora_inicio'], $d['hora_fin']);

        return response()->json([
            'cuota'   => $cuota,
            'minimo'  => $cuota['horas'] < (float) config('casallama.minimo_horas'),
            'ocupada' => $choque ? ['titulo' => $choque->titulo, 'franja' => $choque->franja(), 'estado' => $choque->estadoLabel()] : null,
            'texto'   => $this->mensajes->cotizacion($fecha, $d['hora_inicio'], $d['hora_fin'], $cuota,
                                                     (int) ($d['personas'] ?? 0), $d['coffee_break'] ?? null, $d['nombre'] ?? null),
        ]);
    }

    /* ── Pagos ───────────────────────────────────────────────────── */

    public function registrarPago(Request $request, CasaLlamaReserva $casallama)
    {
        $d = $request->validate([
            'monto'      => 'required|numeric|min:0.01|max:99999',
            'fecha'      => 'required|date',
            'metodo'     => ['required', Rule::in(array_keys(CasaLlamaPago::METODOS))],
            'concepto'   => ['required', Rule::in(array_keys(CasaLlamaPago::CONCEPTOS))],
            'referencia' => 'nullable|string|max:80',
            'notas'      => 'nullable|string|max:300',
        ]);

        if ($casallama->estado === CasaLlamaReserva::ESTADO_CANCELADA) {
            return back()->with('error', 'La reserva está cancelada: no se le pueden registrar cobros.');
        }

        DB::transaction(function () use ($casallama, $d) {
            $casallama->pagos()->create($d + ['usuario_id' => Auth::id()]);
            $casallama->sincronizarCobrado();

            // Con el adelanto en mano la solicitud pasa a confirmada sola.
            if ($casallama->estado === CasaLlamaReserva::ESTADO_SOLICITADA) {
                $casallama->update(['estado' => CasaLlamaReserva::ESTADO_CONFIRMADA]);
            }
        });

        Historial::log('casallama_pago', 'S/ ' . number_format((float) $d['monto'], 2) . ' · ' . $casallama->titulo
            . ' · ' . $casallama->fecha->format('d/m/Y'), 'CasaLlamaReserva', $casallama->id);

        return redirect()->route('casallama.edit', $casallama)
            ->with('success', 'Cobro de S/ ' . number_format((float) $d['monto'], 2) . ' registrado. Saldo: S/ '
                . number_format($casallama->fresh()->saldo(), 2) . '.');
    }

    public function anularPago(Request $request, CasaLlamaReserva $casallama, CasaLlamaPago $pago)
    {
        abort_if($pago->reserva_id !== $casallama->id, 404);
        $request->validate(['motivo' => 'required|string|max:200']);

        if ($pago->anulado_at) {
            return back()->with('error', 'Ese cobro ya estaba anulado.');
        }

        DB::transaction(function () use ($casallama, $pago, $request) {
            $pago->update(['anulado_at' => now(), 'anulado_motivo' => $request->motivo]);
            $casallama->sincronizarCobrado();
        });

        Historial::log('casallama_pago_anulado', 'S/ ' . number_format((float) $pago->monto, 2) . ' · ' . $casallama->titulo
            . ' · ' . $request->motivo, 'CasaLlamaReserva', $casallama->id);

        return redirect()->route('casallama.edit', $casallama)->with('success', 'Cobro anulado.');
    }

    /** Cobros: lo que falta cobrar y lo cobrado últimamente. */
    public function cobros()
    {
        $hoy = Carbon::today();

        $pendientes = CasaLlamaReserva::where('empresa_id', self::EMPRESA)
            ->vivas()->whereRaw('total > adelanto')
            ->orderBy('fecha')->orderBy('hora_inicio')->get();

        $recientes = CasaLlamaPago::with('reserva', 'usuario')
            ->vigentes()->orderByDesc('fecha')->orderByDesc('id')->limit(40)->get();

        return view('casallama.cobros', [
            'hoy'        => $hoy,
            'vencidos'   => $pendientes->filter(fn ($r) => $r->fecha->lt($hoy)),
            'porCobrar'  => $pendientes->filter(fn ($r) => $r->fecha->gte($hoy)),
            'recientes'  => $recientes,
            'mesCobrado' => (float) CasaLlamaPago::vigentes()->whereBetween('fecha', [$hoy->copy()->startOfMonth()->toDateString(), $hoy->toDateString()])->sum('monto'),
        ]);
    }

    /* ── Contrato ────────────────────────────────────────────────── */

    public function contrato(CasaLlamaReserva $casallama, \App\Services\CasaLlamaContrato $contrato)
    {
        $tel = Telefono::normalizar($casallama->telefono);

        return view('casallama.contrato', [
            'reserva' => $casallama,
            'texto'   => $contrato->texto($casallama),
            'waUrl'   => Telefono::esValido($tel) ? 'https://wa.me/' . Telefono::paraWhatsapp($tel) : null,
        ]);
    }

    /* ── Respuestas para WhatsApp ────────────────────────────────── */

    public function respuestas(\App\Services\CasaLlamaRespuestas $respuestas)
    {
        return view('casallama.respuestas', ['respuestas' => $respuestas->todas()]);
    }

    public function guardarRespuesta(Request $request, string $clave, \App\Services\CasaLlamaRespuestas $respuestas)
    {
        $data = $request->validate(['texto' => 'nullable|string|max:4000']);
        $respuestas->guardar($clave, $request->boolean('restaurar') ? null : ($data['texto'] ?? null), Auth::user()?->nombre);

        return redirect()->route('casallama.respuestas', ['#r-' . $clave])->with('success', 'Respuesta guardada.');
    }

    /* ── Reportes ────────────────────────────────────────────────── */

    public function reportes(Request $request)
    {
        $request->validate(['mes' => 'nullable|date_format:Y-m']);
        $mes    = $request->filled('mes') ? Carbon::createFromFormat('Y-m', $request->mes)->startOfMonth() : Carbon::today()->startOfMonth();
        $fin    = $mes->copy()->endOfMonth();
        $previo = $mes->copy()->subMonth();

        $vivas = CasaLlamaReserva::where('empresa_id', self::EMPRESA)->vivas()->entre($mes, $fin)->get();
        $pagos = CasaLlamaPago::vigentes()->whereBetween('fecha', [$mes->toDateString(), $fin->toDateString()])->get();

        $resumen = fn ($rs, $ps) => [
            'eventos'   => $rs->count(),
            'horas'     => round((float) $rs->sum('horas'), 1),
            'facturado' => round((float) $rs->sum('total'), 2),
            'sala'      => round((float) $rs->sum('total') - (float) $rs->sum('coffee_total'), 2),
            'coffee'    => round((float) $rs->sum('coffee_total'), 2),
            'cobrado'   => round((float) $ps->sum('monto'), 2),
            'personas'  => (int) $rs->sum('personas'),
        ];

        $anterior = $resumen(
            CasaLlamaReserva::where('empresa_id', self::EMPRESA)->vivas()->entre($previo, $previo->copy()->endOfMonth())->get(),
            CasaLlamaPago::vigentes()->whereBetween('fecha', [$previo->toDateString(), $previo->copy()->endOfMonth()->toDateString()])->get()
        );

        // Serie de los últimos 6 meses para ver la tendencia.
        $serie = [];
        for ($m = $mes->copy()->subMonths(5); $m->lte($mes); $m->addMonth()) {
            $rs = CasaLlamaReserva::where('empresa_id', self::EMPRESA)->vivas()->entre($m, $m->copy()->endOfMonth())->get();
            $serie[] = ['mes' => $m->locale('es')->isoFormat('MMM YY'), 'facturado' => round((float) $rs->sum('total'), 2),
                        'horas' => round((float) $rs->sum('horas'), 1), 'eventos' => $rs->count()];
        }

        return view('casallama.reportes', [
            'mes'          => $mes,
            'actual'       => $resumen($vivas, $pagos),
            'anterior'     => $anterior,
            'ocupacion'    => $this->agenda->ociosidad($mes, $fin),
            'porModalidad' => $vivas->groupBy('modalidad')->map(fn ($g) => ['n' => $g->count(), 'horas' => round((float) $g->sum('horas'), 1), 'total' => round((float) $g->sum('total'), 2)])->sortByDesc('total'),
            'porTipo'      => $vivas->groupBy('tipo_evento')->map(fn ($g) => ['n' => $g->count(), 'total' => round((float) $g->sum('total'), 2)])->sortByDesc('total'),
            'porMetodo'    => $pagos->groupBy('metodo')->map(fn ($g) => round((float) $g->sum('monto'), 2))->sortDesc(),
            'porDia'       => $vivas->groupBy(fn ($r) => $r->fecha->dayOfWeek)->map(fn ($g) => $g->count()),
            'facilitadores' => $vivas->groupBy(fn ($r) => mb_strtolower(trim($r->facilitador)))->map(fn ($g) => [
                'nombre' => $g->first()->facilitador, 'n' => $g->count(), 'total' => round((float) $g->sum('total'), 2),
            ])->sortByDesc('total')->take(8),
            'serie'        => $serie,
            'saldos'       => $vivas->filter(fn ($r) => $r->saldo() > 0)->sortBy('fecha'),
            'mesAnterior'  => $previo->format('Y-m'),
            'mesSiguiente' => $mes->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        return $this->guardar(new CasaLlamaReserva(), $datos, 'creada');
    }

    public function edit(CasaLlamaReserva $casallama)
    {
        $tel = Telefono::normalizar($casallama->telefono);

        return view('casallama.form', [
            'reserva'   => $casallama,
            'fecha'     => $casallama->fecha->toDateString(),
            'beneficio' => $this->beneficio,
            'pagos'     => $casallama->pagos()->with('usuario')->get(),
            'mensaje'   => $this->mensajes->confirmacion($casallama),
            'waUrl'     => Telefono::esValido($tel) ? 'https://wa.me/' . Telefono::paraWhatsapp($tel) : null,
        ]);
    }

    public function update(Request $request, CasaLlamaReserva $casallama)
    {
        $datos = $this->validar($request, $casallama->id);

        return $this->guardar($casallama, $datos, 'actualizada');
    }

    public function cancelar(Request $request, CasaLlamaReserva $casallama)
    {
        $request->validate(['motivo' => 'nullable|string|max:200']);

        $casallama->update([
            'estado' => CasaLlamaReserva::ESTADO_CANCELADA,
            'notas'  => trim((string) $casallama->notas . "\nCancelada: " . ($request->motivo ?: 'sin motivo')),
        ]);

        Historial::log('casallama_cancelada', $casallama->titulo . ' · '
            . $casallama->fecha->format('d/m/Y'), 'CasaLlamaReserva', $casallama->id);

        return redirect()->route('casallama.index')->with('success', 'Reserva cancelada. La sala queda libre.');
    }

    /* ── Interno ─────────────────────────────────────────────────── */

    private function validar(Request $request, ?int $excluirId = null): array
    {
        $datos = $request->validate([
            'fecha'       => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin'    => ['required', 'regex:/^(?:[01]\d|2[0-4]):[0-5]\d$/', 'after:hora_inicio'],
            'titulo'      => 'required|string|max:160',
            'tipo_evento' => ['required', Rule::in(array_keys(config('casallama.tipos_evento')))],
            'facilitador' => 'required|string|max:160',
            'telefono'    => 'nullable|string|max:32',
            'email'       => 'nullable|email|max:160',
            'documento_cliente' => 'nullable|string|max:20',
            'personas'    => 'nullable|integer|min:1|max:50',
            'modalidad'   => ['required', Rule::in(array_keys(config('casallama.modalidades')))],
            'coffee_break' => ['nullable', Rule::in(array_keys(config('casallama.coffee')))],
            'habitaciones_acreditadas' => 'nullable|integer|min:0|max:20',
            'adelanto'    => 'nullable|numeric|min:0',
            'metodo_pago' => 'nullable|string|max:30',
            'estado'      => ['required', Rule::in(array_keys(config('casallama.estados')))],
            'notas'       => 'nullable|string|max:1000',
        ]);

        $fecha = Carbon::parse($datos['fecha'])->startOfDay();

        // La sala es una sola: no puede haber dos reservas vivas pisándose.
        if (in_array($datos['estado'], CasaLlamaReserva::ESTADOS_VIVOS, true)) {
            $choque = $this->agenda->solapada($fecha, $datos['hora_inicio'], $datos['hora_fin'], $excluirId);
            if ($choque) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'Ya hay algo en la sala ese día: «' . $choque->titulo . '» de '
                        . $choque->franja() . '. Elige otra franja o cancela la otra reserva.',
                ]);
            }
        }

        // Dentro del horario de apertura, salvo huéspedes (7:00–23:00).
        $esHuesped = $datos['modalidad'] === 'huesped';
        $ap = $esHuesped ? config('casallama.huesped.apertura') : config('casallama.horario.apertura');
        $ci = $esHuesped ? config('casallama.huesped.cierre')   : config('casallama.horario.cierre');
        if ($datos['hora_inicio'] < substr($ap, 0, 5) || $datos['hora_fin'] > substr($ci, 0, 5)) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'La sala está abierta de ' . substr($ap, 0, 5) . ' a ' . substr($ci, 0, 5)
                    . ($esHuesped ? ' para huéspedes.' : '.'),
            ]);
        }

        $datos['fecha'] = $fecha;

        return $datos;
    }

    private function guardar(CasaLlamaReserva $reserva, array $datos, string $verbo)
    {
        $fecha  = $datos['fecha'];
        $habs   = (int) ($datos['habitaciones_acreditadas'] ?? 0);

        $bono  = $this->beneficio->calcular($fecha, $habs, $datos['hora_inicio']);
        $cuota = $this->agenda->cotizar($fecha, $datos['hora_inicio'], $datos['hora_fin'],
                                        $datos['modalidad'], $bono['horas'],
                                        $datos['coffee_break'] ?? null, (int) ($datos['personas'] ?? 0));

        // El adelanto que se escribe al crear se convierte en el primer cobro;
        // después los cobros se registran uno a uno y `adelanto` es su suma.
        $adelantoInicial = ! $reserva->exists ? (float) ($datos['adelanto'] ?? 0) : null;
        unset($datos['adelanto']);

        $reserva->fill($datos + [
            'empresa_id'        => self::EMPRESA,
            'horas'             => $cuota['horas'],
            'horas_cobradas'    => $cuota['horas_cobradas'],
            'horas_bonificadas' => round($cuota['horas'] - $cuota['horas_cobradas'], 1),
            'precio_hora'       => $cuota['precio_hora'],
            'coffee_total'      => $cuota['coffee'],
            'total'             => $cuota['total'],
        ]);
        if (! $reserva->exists) {
            $reserva->created_by = Auth::id();
        }
        $reserva->save();

        if ($adelantoInicial > 0) {
            $reserva->pagos()->create([
                'fecha'      => Carbon::today()->toDateString(),
                'monto'      => $adelantoInicial,
                'metodo'     => $this->metodoDesdeTexto($datos['metodo_pago'] ?? null),
                'concepto'   => 'adelanto',
                'usuario_id' => Auth::id(),
            ]);
            $reserva->sincronizarCobrado();
        }

        Historial::log('casallama_' . $verbo, $reserva->titulo . ' · ' . $fecha->format('d/m/Y')
            . ' · ' . $reserva->franja() . ' · S/ ' . number_format((float) $reserva->total, 2),
            'CasaLlamaReserva', $reserva->id);

        $aviso = 'Reserva ' . $verbo . '. Total S/ ' . number_format((float) $reserva->total, 2) . '.';
        if ((float) $reserva->horas_bonificadas > 0) {
            $aviso .= ' Incluye ' . rtrim(rtrim(number_format((float) $reserva->horas_bonificadas, 1), '0'), '.')
                . ' h bonificadas por las habitaciones de sus alumnos.';
        }

        return redirect()->route('casallama.edit', $reserva)->with('success', $aviso);
    }

    private function metodoDesdeTexto(?string $texto): string
    {
        $t = mb_strtolower((string) $texto);

        return match (true) {
            str_contains($t, 'yape') || str_contains($t, 'plin') => 'yape_plin',
            str_contains($t, 'transf') || str_contains($t, 'bcp') || str_contains($t, 'interbank') => 'transferencia',
            str_contains($t, 'efect') => 'efectivo',
            str_contains($t, 'pos') || str_contains($t, 'tarjeta') => 'pos',
            default => 'yape_plin',
        };
    }
}
