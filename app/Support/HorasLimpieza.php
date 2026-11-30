<?php

namespace App\Support;

use App\Models\Habitacion;
use App\Models\HorarioSemana;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Habitaciones por horas vistas desde limpieza: cuándo salen y si salen a
 * tiempo para limpiarlas antes de que termine el turno de limpieza
 * (HorarioSemana::$horasLimpieza: 22:00, el domingo 20:00). El límite es
 * media hora antes del fin del turno.
 */
class HorasLimpieza
{
    public const MARGEN_MINUTOS = 30;

    /** @return array{ahora: Carbon, fin: Carbon, limite: Carbon, porHoras: Collection} */
    public static function hoy(?Collection $ocupadas = null): array
    {
        $ahora   = Carbon::now('America/Lima');
        $horario = HorarioSemana::$horasLimpieza[$ahora->dayOfWeekIso - 1] ?? '12:00 – 22:00';
        $fin     = Carbon::parse($ahora->toDateString() . ' ' . trim(explode('–', $horario)[1] ?? '22:00'), 'America/Lima');

        $ocupadas ??= Habitacion::where('estado', 'ocupada')->with('estanciaActiva.cliente')->get();

        $porHoras = $ocupadas
            ->filter(fn ($h) => $h->estanciaActiva?->tipo_llegada === 'horas')
            ->sortBy(fn ($h) => (string) self::salida($h->estanciaActiva))
            ->values();

        return [
            'ahora'    => $ahora,
            'fin'      => $fin,
            'limite'   => $fin->copy()->subMinutes(self::MARGEN_MINUTOS),
            'porHoras' => $porHoras,
        ];
    }

    public static function salida($estancia): ?Carbon
    {
        return $estancia?->checkout_fecha
            ? Carbon::parse($estancia->checkout_fecha->format('Y-m-d') . ' ' . ($estancia->checkout_hora ?: '12:00'), 'America/Lima')
            : null;
    }
}
