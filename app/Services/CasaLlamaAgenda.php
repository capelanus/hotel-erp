<?php

namespace App\Services;

use App\Models\CasaLlamaReserva;
use App\Models\Estancia;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Agenda de Sala de Eventos: qué horas están ocupadas, cuáles quedan libres y
 * cuánto se cobra por ellas.
 *
 * Todo el cálculo de dinero vive aquí y no en el controlador, para que el
 * precio que ve recepción al reservar y el que se guarda sean el mismo.
 */
class CasaLlamaAgenda
{
    private const EMPRESA = 1;

    /** Tope para no recalcular medio año en una sola pantalla. */
    public const DIAS_MAX = 62;

    /* ═══════════════ Ocupación ═══════════════ */

    /**
     * ¿Hay otra reserva viva pisando esta franja?
     *
     * Dos franjas se solapan si cada una empieza antes de que acabe la otra.
     * Se comparan como cadenas "HH:MM:SS", que en MySQL y en PHP ordenan igual
     * que las horas que representan.
     */
    public function solapada(Carbon $fecha, string $inicio, string $fin, ?int $excluirId = null): ?CasaLlamaReserva
    {
        return CasaLlamaReserva::where('empresa_id', self::EMPRESA)
            ->vivas()
            ->whereDate('fecha', $fecha->toDateString())
            ->when($excluirId, fn ($q) => $q->where('id', '!=', $excluirId))
            ->where('hora_inicio', '<', $this->hhmmss($fin))
            ->where('hora_fin', '>', $this->hhmmss($inicio))
            ->first();
    }

    /**
     * Ocupación día a día para el calendario.
     *
     * @return array{desde: Carbon, fechas: list<string>, dias: array<string, array{reservas: list<array<string,mixed>>, horas_ocupadas: float, horas_abiertas: float}>}
     */
    public function rango(Carbon $desde, int $dias): array
    {
        $desde = $desde->copy()->startOfDay();
        $dias  = max(1, min(self::DIAS_MAX, $dias));
        $hasta = $desde->copy()->addDays($dias - 1);

        $reservas = CasaLlamaReserva::where('empresa_id', self::EMPRESA)
            ->entre($desde, $hasta)
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->groupBy(fn (CasaLlamaReserva $r) => $r->fecha->toDateString());

        $abiertas = $this->horasAbiertasAlDia();

        $fechas = [];
        $porDia = [];
        for ($d = $desde->copy(); $d->lte($hasta); $d->addDay()) {
            $clave    = $d->toDateString();
            $fechas[] = $clave;
            $delDia   = ($reservas[$clave] ?? collect())->values();

            $porDia[$clave] = [
                'reservas'       => $delDia->map(fn (CasaLlamaReserva $r) => [
                    'id'        => $r->id,
                    'titulo'    => $r->titulo,
                    'tipo'      => $r->tipoEventoLabel(),
                    'franja'    => $r->franja(),
                    'horas'     => (float) $r->horas,
                    'estado'    => $r->estado,
                    'estado_lbl'=> $r->estadoLabel(),
                    'total'     => (float) $r->total,
                    'bonificadas' => (float) $r->horas_bonificadas,
                ])->all(),
                'horas_ocupadas' => (float) $delDia->whereIn('estado', CasaLlamaReserva::ESTADOS_VIVOS)->sum('horas'),
                'horas_abiertas' => $abiertas,
            ];
        }

        return ['desde' => $desde, 'fechas' => $fechas, 'dias' => $porDia];
    }

    /** Horas que la sala está abierta al público cada día (8:00–24:00 = 16). */
    public function horasAbiertasAlDia(): float
    {
        $a = Carbon::createFromTimeString(config('casallama.horario.apertura'));
        $c = Carbon::createFromTimeString(config('casallama.horario.cierre'));

        return round($a->diffInMinutes($c) / 60, 1);
    }

    /**
     * Cuánta sala se está quedando sin vender. Es el dato que decide si el
     * beneficio del facilitador sale a cuenta: regalar horas ociosas casi no
     * cuesta nada, regalar horas que ya se vendían cuesta la tarifa entera.
     *
     * @return array{horas_abiertas: float, horas_ocupadas: float, ocupacion_pct: float, reservas: int, ingresos: float}
     */
    public function ociosidad(Carbon $desde, Carbon $hasta): array
    {
        $reservas = CasaLlamaReserva::where('empresa_id', self::EMPRESA)
            ->vivas()->entre($desde, $hasta)->get();

        $dias     = $desde->diffInDays($hasta) + 1;
        $abiertas = round($dias * $this->horasAbiertasAlDia(), 1);
        $ocupadas = round((float) $reservas->sum('horas'), 1);

        return [
            'horas_abiertas' => $abiertas,
            'horas_ocupadas' => $ocupadas,
            'ocupacion_pct'  => $abiertas > 0 ? round(100 * $ocupadas / $abiertas, 1) : 0.0,
            'reservas'       => $reservas->count(),
            'ingresos'       => round((float) $reservas->sum('total'), 2),
        ];
    }

    /* ═══════════════ Precio ═══════════════ */

    /**
     * Cotiza una franja.
     *
     * Desde noviembre de 2026 la hora es PLANA (S/ 80 a cualquier hora y
     * cualquier día) y el descuento se gana con el coffee break, no con el
     * horario: con Dulce y Salado para el mínimo de personas, la hora baja a
     * S/ 60. Antes había banda de día y de noche; ya no.
     *
     * @param  string|null  $coffee    clave de config('casallama.coffee'), o null
     * @param  int          $personas  cuántas asisten (el coffee se cobra por persona)
     * @return array{horas: float, precio_hora: float, horas_cobradas: float, sala: float, coffee: float, total: float, detalle: string, descuento_coffee: bool}
     */
    public function cotizar(Carbon $fecha, string $inicio, string $fin, string $modalidad,
                            float $bonificadas = 0.0, ?string $coffee = null, int $personas = 0): array
    {
        $horas = $this->horasEntre($inicio, $fin);
        $t     = config('casallama.tarifas');
        $finde = in_array($fecha->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);

        // ¿El coffee break elegido baja la hora de sala?
        $cfgCoffee = $coffee ? (config('casallama.coffee')[$coffee] ?? null) : null;
        $descuento = (bool) ($cfgCoffee['activa_descuento'] ?? false)
            && $personas >= (int) $t['coffee_minimo_pax'];

        // Las horas regaladas salen del total, pero nunca por debajo del
        // mínimo pagado (ver config: el beneficio suma, no sustituye).
        $minimoPagado  = (float) config('casallama.beneficio_facilitador.minimo_pagado', 0);
        $horasCobradas = max(min($horas, $minimoPagado), $horas - $bonificadas);

        switch ($modalidad) {
            case 'medio_dia':
                $precio  = $finde ? (float) $t['medio_dia_finde'] : (float) $t['medio_dia_semana'];
                $hora    = round($precio / max(1, (float) $t['medio_dia_horas']), 2);
                $sala    = $bonificadas > 0 ? round($hora * $horasCobradas, 2) : $precio;
                $detalle = 'Medio día ' . ($finde ? 'de fin de semana' : 'entre semana');
                break;

            case 'dia_completo':
                $precio  = (float) $t['dia_completo'];
                $hora    = round($precio / max(1, (float) $t['dia_completo_horas']), 2);
                $sala    = $bonificadas > 0 ? round($hora * $horasCobradas, 2) : $precio;
                $detalle = 'Día completo';
                break;

            case 'bono':
                // El bono se paga una vez y se va consumiendo; cada reserva que
                // lo usa no vuelve a cobrar la sala.
                $hora    = round((float) $t['bono_precio'] / max(1, (float) $t['bono_horas']), 2);
                $sala    = 0.0;
                $detalle = 'Descuenta del bono de ' . $t['bono_horas'] . ' h';
                break;

            case 'huesped':
            case 'cortesia':
                $hora    = 0.0;
                $sala    = 0.0;
                $horasCobradas = 0.0;
                $detalle = $modalidad === 'huesped' ? 'Hora gratis del huésped' : 'Cortesía';
                break;

            default: // 'hora'
                $hora    = $descuento ? (float) $t['hora_con_coffee'] : (float) $t['hora'];
                $sala    = round($hora * $horasCobradas, 2);
                $detalle = $descuento
                    ? 'Hora con coffee break (' . $cfgCoffee['label'] . ' para ' . $personas . ')'
                    : 'Tarifa por hora';
        }

        $costeCoffee = $cfgCoffee ? round((float) $cfgCoffee['precio'] * max(0, $personas), 2) : 0.0;

        return [
            'horas'            => $horas,
            'precio_hora'      => $hora,
            'horas_cobradas'   => round($horasCobradas, 1),
            'sala'             => round($sala, 2),
            'coffee'           => $costeCoffee,
            'total'            => round($sala + $costeCoffee, 2),
            'detalle'          => $detalle,
            'descuento_coffee' => $descuento,
        ];
    }

    /* ═══════════════ Utilidades ═══════════════ */

    public function horasEntre(string $inicio, string $fin): float
    {
        $a = Carbon::createFromTimeString($this->hhmmss($inicio));
        $b = Carbon::createFromTimeString($this->hhmmss($fin));

        return round($a->diffInMinutes($b) / 60, 1);
    }

    /** Acepta "14:00" y "14:00:00" y devuelve siempre "14:00:00". */
    private function hhmmss(string $hora): string
    {
        return strlen($hora) === 5 ? $hora . ':00' : $hora;
    }

    /** Habitaciones ocupadas esa noche, para contrastar lo que declara el facilitador. */
    public function habitacionesOcupadas(Carbon $fecha): int
    {
        return Estancia::where('empresa_id', self::EMPRESA)
            ->where('estado', 'ocupada')
            ->whereDate('checkin_fecha', '<=', $fecha->toDateString())
            ->whereDate('checkout_fecha', '>', $fecha->toDateString())
            ->distinct()
            ->count('habitacion_id');
    }
}
