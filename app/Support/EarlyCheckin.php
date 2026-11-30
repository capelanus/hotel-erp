<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Cobro por llegar antes del check-in de las 13:00: S/ 5 por cada hora
 * (o fracción) entre las 07:00 y las 13:00. Llegar a las 10:00 son S/ 15;
 * a las 12:00, S/ 5. Antes de las 07:00 o desde las 13:00 no se cobra
 * (de madrugada, la noche ya está pagada).
 *
 * La misma regla la usan recepción (ReservaController) y la web (/reservar),
 * que además la muestra junto a cada hora para que el huésped no se lleve
 * sorpresas al llegar.
 */
class EarlyCheckin
{
    public const POR_HORA = 5.0;
    public const DESDE    = '07:00';
    public const CHECKIN  = '13:00';

    public static function cobro(?string $horaLlegada): ?float
    {
        if (! $horaLlegada) {
            return null;
        }
        $hora     = Carbon::parse($horaLlegada);
        $inicio   = $hora->copy()->setTimeFromTimeString(self::DESDE);
        $estandar = $hora->copy()->setTimeFromTimeString(self::CHECKIN);

        if ($hora->lt($inicio) || $hora->gte($estandar)) {
            return null;
        }

        // Carbon 3 devuelve diferencias en float: se cuentan horas empezadas.
        $horas = (int) ceil($hora->diffInMinutes($estandar) / 60);

        return $horas * self::POR_HORA;
    }

    /** "+ S/ 15" para mostrar junto a la hora, o null si no hay cobro. */
    public static function etiqueta(?string $horaLlegada): ?string
    {
        $c = self::cobro($horaLlegada);

        return $c ? '+ S/ ' . number_format($c, 0) : null;
    }
}
