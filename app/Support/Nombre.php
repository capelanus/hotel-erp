<?php

namespace App\Support;

use Illuminate\Support\Str;

class Nombre
{
    /** minúsculas, sin tildes, sin signos, espacios simples. */
    public static function normalizar(?string $raw): string
    {
        $s = Str::ascii(mb_strtolower(trim((string) $raw)));
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** @return string[] tokens de 3+ letras */
    public static function tokens(?string $raw): array
    {
        return array_values(array_filter(
            explode(' ', self::normalizar($raw)),
            fn ($t) => strlen($t) >= 3
        ));
    }

    /**
     * 0..1: proporción de tokens del nombre corto presentes en el largo.
     * Dos nombres "coinciden" con >= 0.5 y al menos 2 tokens en común
     * (o 1 si alguno de los dos tiene un solo token).
     */
    public static function similitud(?string $a, ?string $b): float
    {
        $ta = self::tokens($a);
        $tb = self::tokens($b);
        if (! $ta || ! $tb) {
            return 0.0;
        }
        [$corto, $largo] = count($ta) <= count($tb) ? [$ta, $tb] : [$tb, $ta];
        $comunes = count(array_intersect($corto, $largo));
        return $comunes / count($corto);
    }

    /** Nombres que no sirven para identificar a nadie (ni para Migraciones). */
    private const GENERICOS = [
        'huesped', 'cliente', 'pasajero', 'titular', 'sin nombre', 'no tiene',
        'na', 'nn', 'x', 'xx', 'xxx', 'xxxx', 'test', 'prueba', 'varios',
    ];

    public static function esSospechoso(?string $nombre): bool
    {
        $limpio = trim((string) $nombre);
        if ($limpio === '') {
            return true;
        }

        // Solo dígitos: pasa cuando se pega el DNI en el campo del nombre
        if (preg_match('/^\d+$/', preg_replace('/\s+/', '', $limpio))) {
            return true;
        }

        // Menos de 3 letras reales
        if (mb_strlen(preg_replace('/[^\p{L}]/u', '', $limpio)) < 3) {
            return true;
        }

        return in_array(self::normalizar($limpio), self::GENERICOS, true);
    }

    public static function coinciden(?string $a, ?string $b): bool
    {
        $ta = self::tokens($a);
        $tb = self::tokens($b);
        if (! $ta || ! $tb) {
            return false;
        }
        $comunes = count(array_intersect($ta, $tb));
        $minimo  = (count($ta) === 1 || count($tb) === 1) ? 1 : 2;
        return $comunes >= $minimo && self::similitud($a, $b) >= 0.5;
    }
}
