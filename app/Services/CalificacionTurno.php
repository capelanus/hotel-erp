<?php

namespace App\Services;

use App\Models\Estancia;
use App\Models\HorarioSemana;
use App\Models\Tarea;
use App\Models\TareaCompletacion;
use App\Models\Turno;
use App\Support\Nombre;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * La nota de un turno de recepción: qué hizo y qué no, según el turno que
 * le tocaba. Todo sale de lo que el sistema ya registra (tareas marcadas,
 * hora de inicio de sesión, cuadre de caja, check-ins), así que no depende
 * de la opinión de nadie.
 */
class CalificacionTurno
{
    /** Minutos antes de la hora en que alguien ya cuenta como «el del turno siguiente». */
    private const MARGEN = 60;

    /* ═══════════ Qué turno es y a qué hora tocaba ═══════════ */

    /**
     * El turno que le tocaba según el horario de la semana; si no estaba
     * programado, el turno cuya hora de inicio queda más cerca de cuando entró.
     *
     * @return array{tipo: string, programada: Carbon, programado: bool}
     */
    public function tipoDe(Turno $turno): array
    {
        $inicio = Carbon::parse($turno->inicio_turno);
        // Quien entra a las 06:30 es el de la mañana, no la noche de ayer.
        $ref     = $inicio->copy()->addMinutes(self::MARGEN);
        $negocio = ($ref->hour < 7 ? $ref->copy()->subDay() : $ref->copy())->startOfDay();
        $dia     = $negocio->dayOfWeekIso - 1; // 0 = lunes

        $programados = HorarioSemana::where('semana_inicio', $negocio->copy()->startOfWeek(Carbon::MONDAY)->toDateString())
            ->where('dia', $dia)->where('usuario_id', $turno->usuario_id)
            ->pluck('turno')->filter(fn ($t) => isset(HorarioSemana::$turnosRecepcion[$t]));

        $candidatos = $programados->isNotEmpty()
            ? $programados
            : collect(HorarioSemana::$turnosRecepcion)->filter(fn ($t) => in_array($dia, $t['dias'], true))->keys();

        $horaDe = fn (string $t) => $negocio->copy()->setTime((int) config("calificacion.inicio.$t", 7), 0);
        $tipo = $candidatos->sortBy(fn ($t) => abs($horaDe($t)->diffInMinutes($inicio, false)))->first() ?? 'manana';

        return ['tipo' => $tipo, 'programada' => $horaDe($tipo), 'programado' => $programados->isNotEmpty()];
    }

    /** Anota en el turno qué turno fue y cuántos minutos tarde entró (una sola vez). */
    public function fichar(Turno $turno): Turno
    {
        if ($turno->turno_tipo && $turno->hora_programada) {
            return $turno;
        }
        $t = $this->tipoDe($turno);
        $turno->update([
            'turno_tipo'      => $t['tipo'],
            'hora_programada' => $t['programada'],
            'minutos_tarde'   => (int) round($t['programada']->diffInSeconds(Carbon::parse($turno->inicio_turno), false) / 60),
        ]);

        return $turno;
    }

    /* ═══════════ Tareas ═══════════ */

    /** Tareas activas que le tocan a este turno (las de todos y las de su turno). */
    public function tareasDe(Turno $turno): Collection
    {
        $this->fichar($turno);

        return Tarea::where('empresa_id', $turno->usuario?->empresa_id ?? 1)
            ->where('activa', true)
            ->where(fn ($q) => $q->whereNull('usuario_id')->orWhere('usuario_id', $turno->usuario_id))
            ->where(fn ($q) => $q->whereNull('turno')->orWhere('turno', $turno->turno_tipo))
            ->orderBy('tipo')->orderBy('orden')
            ->get();
    }

    /** Ids de tareas marcadas en este turno. */
    public function hechasDe(Turno $turno): Collection
    {
        $negocio = self::fechaNegocio(Carbon::parse($turno->inicio_turno));

        return TareaCompletacion::where('usuario_id', $turno->usuario_id)
            ->where(fn ($q) => $q->where('turno_id', $turno->id)
                // Marcas anteriores a este cambio: por día, sin turno.
                ->orWhere(fn ($q2) => $q2->whereNull('turno_id')->where('fecha_negocio', $negocio)))
            ->pluck('tarea_id')->unique()->values();
    }

    public static function fechaNegocio(Carbon $c): string
    {
        return ($c->hour < 7 ? $c->copy()->subDay() : $c)->toDateString();
    }

    /* ═══════════ La nota ═══════════ */

    /**
     * Con el turno abierto la nota es provisional: caja y cierre aún no se
     * pueden evaluar y quedan fuera del cálculo (se reparte su peso).
     *
     * @return array{total: float, estrellas: float, provisional: bool, turno: string, partes: array<string, array>, faltan: list<string>}
     */
    public function calcular(Turno $turno): array
    {
        $this->fichar($turno);
        $cerrado = $turno->estado === 'cerrado';
        $pesos   = config('calificacion.pesos');
        $partes  = [];
        $faltan  = [];

        // Tareas
        $tareas = $this->tareasDe($turno);
        $hechas = $this->hechasDe($turno);
        $nHechas = $tareas->whereIn('id', $hechas)->count();
        $pend = $tareas->whereNotIn('id', $hechas);
        $partes['tareas'] = [
            'label'   => 'Tareas del turno',
            'puntos'  => $tareas->isEmpty() ? null : round($nHechas / $tareas->count() * 100, 1),
            'detalle' => $tareas->isEmpty() ? 'No hay tareas definidas para este turno'
                : "$nHechas de {$tareas->count()} hechas",
            'pendientes' => $pend->pluck('titulo')->values()->all(),
        ];
        foreach ($pend as $t) {
            $faltan[] = 'Tarea: ' . $t->titulo;
        }

        // Puntualidad
        $min = (int) $turno->minutos_tarde;
        $puntos = 0;
        if ($min <= 0) {
            $puntos = 100;
        } else {
            foreach (config('calificacion.puntualidad') as $hasta => $p) {
                if ($min <= $hasta) { $puntos = $p; break; }
            }
        }
        $prog = Carbon::parse($turno->hora_programada);
        $partes['puntualidad'] = [
            'label'   => 'Puntualidad',
            'puntos'  => $puntos,
            'detalle' => 'Entró ' . Carbon::parse($turno->inicio_turno)->format('H:i') . ' · tocaba ' . $prog->format('H:i')
                . ($min > 0 ? " · $min min tarde" : ($min < 0 ? ' · ' . abs($min) . ' min antes' : ' · en punto')),
        ];

        // Registros completos
        $hasta = $turno->fin_turno ? Carbon::parse($turno->fin_turno) : now();
        $checkins = Estancia::with('cliente:id,nombre,numero_documento,nacionalidad')
            ->where('recepcionista_id', $turno->usuario_id)
            ->where('tipo_llegada', '!=', 'horas')
            ->whereBetween('created_at', [Carbon::parse($turno->inicio_turno), $hasta])
            ->get();
        $malos = $checkins->filter(function ($e) {
            $doc = trim((string) $e->cliente?->numero_documento);

            return $doc === '' || preg_match('/^x+$/i', $doc) || Nombre::esSospechoso($e->cliente?->nombre)
                || trim((string) $e->cliente?->nacionalidad) === '';
        });
        $partes['registros'] = [
            'label'   => 'Registros completos',
            'puntos'  => $checkins->isEmpty() ? null : round(($checkins->count() - $malos->count()) / $checkins->count() * 100, 1),
            'detalle' => $checkins->isEmpty() ? 'Sin check-ins por noche en el turno'
                : ($malos->isEmpty() ? "{$checkins->count()} check-ins, todos completos"
                    : "{$malos->count()} de {$checkins->count()} check-ins sin documento, nombre o nacionalidad"),
        ];
        if ($malos->isNotEmpty()) {
            $faltan[] = 'Completar ' . $malos->count() . ' check-in(s) sin documento, nombre o nacionalidad';
        }

        // Caja y cierre: solo con el turno cerrado
        if ($cerrado) {
            $contado = $turno->cerrado_manual === true;
            $dif = $turno->diferenciaCierre();
            $pCaja = 0;
            if ($contado && $dif !== null) {
                foreach (config('calificacion.caja') as $hastaS => $p) {
                    if (abs($dif) <= $hastaS + 0.009) { $pCaja = $p; break; }
                }
            }
            $partes['caja'] = [
                'label'   => 'Cuadre de caja',
                'puntos'  => $pCaja,
                'detalle' => ! $contado ? 'No contó la caja'
                    : ($dif === null ? 'Sin dato de lo esperado'
                        : (abs($dif) < 0.01 ? 'Cuadró' : ($dif < 0 ? 'Faltaron' : 'Sobraron') . ' S/ ' . number_format(abs($dif), 2))),
            ];
            $partes['cierre'] = [
                'label'   => 'Cierre del turno',
                'puntos'  => $contado ? 100 : 0,
                'detalle' => $contado ? 'Cerró contando la caja' : 'Lo cerró el sistema: no hizo el cierre',
            ];
        } else {
            $partes['caja']   = ['label' => 'Cuadre de caja', 'puntos' => null, 'detalle' => 'Se evalúa al cerrar'];
            $partes['cierre'] = ['label' => 'Cierre del turno', 'puntos' => null, 'detalle' => 'Se evalúa al cerrar'];
            $faltan[] = 'Cerrar el turno contando la caja';
        }

        // Nota: promedio ponderado de lo que sí se puede evaluar.
        $suma = 0; $peso = 0;
        foreach ($partes as $k => &$p) {
            $p['peso'] = (int) ($pesos[$k] ?? 0);
            if ($p['puntos'] !== null) {
                $suma += $p['puntos'] * $p['peso'];
                $peso += $p['peso'];
            }
        }
        unset($p);
        $total = $peso > 0 ? round($suma / $peso, 1) : 0.0;

        return [
            'total'       => $total,
            'estrellas'   => round($total / 20, 1),
            'provisional' => ! $cerrado,
            'turno'       => $turno->turno_tipo,
            'partes'      => $partes,
            'faltan'      => $faltan,
        ];
    }

    /** Calcula y deja guardada la nota de un turno cerrado. */
    public function guardar(Turno $turno): array
    {
        $c = $this->calcular($turno);
        if ($turno->estado === 'cerrado') {
            $turno->update(['calificacion' => $c['total'], 'calificacion_detalle' => $c]);
        }

        return $c;
    }

    public static function turnoLabel(?string $tipo): string
    {
        return HorarioSemana::$turnosRecepcion[$tipo]['label'] ?? '—';
    }

    /** Color según la nota: verde, ámbar o rojo. */
    public static function color(float $nota): string
    {
        return $nota >= 85 ? '#2F7D52' : ($nota >= 65 ? '#B8862F' : '#B5473C');
    }
}
