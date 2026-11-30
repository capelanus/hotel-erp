<?php

namespace App\Support;

use App\Models\Reserva;

/**
 * Código corto que el huésped dicta al llegar ("mi código es LL-4K7Q").
 *
 * Distinto de token_confirmacion: ese es largo y va en la URL pública de la
 * confirmación web, así que no puede ser adivinable. Este es para decirlo en
 * voz alta por teléfono o leerlo de una captura de WhatsApp, y por eso evita
 * los caracteres que se confunden al dictar o al leer: 0/O, 1/I/L, 2/Z, 5/S,
 * 8/B. Lo que queda son 25 símbolos sin ambigüedad.
 */
class CodigoReserva
{
    public const PREFIJO = 'LL-';

    /** Sin 0 O 1 I L 2 Z 5 S 8 B. */
    private const ALFABETO = 'ACDEFGHJKMNPQRTUVWXY34679';

    private const LARGO = 4;

    /** Intentos antes de rendirse; con 25^4 combinaciones nunca debería agotarlos. */
    private const INTENTOS = 40;

    /** Genera un código que no esté en uso. */
    public static function generar(): string
    {
        for ($i = 0; $i < self::INTENTOS; $i++) {
            $codigo = self::aleatorio();
            if (! Reserva::where('codigo', $codigo)->exists()) {
                return $codigo;
            }
        }

        // Salida de emergencia: un carácter más hace el espacio 25 veces mayor.
        return self::aleatorio(self::LARGO + 1);
    }

    private static function aleatorio(int $largo = self::LARGO): string
    {
        $codigo = '';
        $max    = strlen(self::ALFABETO) - 1;

        for ($i = 0; $i < $largo; $i++) {
            $codigo .= self::ALFABETO[random_int(0, $max)];
        }

        return self::PREFIJO . $codigo;
    }

    /**
     * Normaliza lo que teclea recepción: acepta "ll-4k7q", "4K7Q", "ll 4k7q"
     * y "LL 4K7Q". No intenta adivinar letras mal tecleadas: si alguien
     * escribe una O donde iba una Q, la búsqueda no encuentra nada y vuelve a
     * teclear. Es preferible a traer la reserva de otro huésped.
     */
    public static function normalizar(?string $texto): ?string
    {
        $cuerpo = self::cuerpo($texto);

        return $cuerpo === '' ? null : self::PREFIJO . $cuerpo;
    }

    /** El código sin prefijo ni separadores, en mayúsculas. */
    private static function cuerpo(?string $texto): string
    {
        $cuerpo = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $texto)));

        return str_starts_with($cuerpo, 'LL') ? substr($cuerpo, 2) : $cuerpo;
    }

    /** ¿Tiene pinta de código? Sirve para decidir si buscar por código o por nombre. */
    public static function pareceCodigo(?string $texto): bool
    {
        $cuerpo = self::cuerpo($texto);
        $largo  = strlen($cuerpo);

        // Entre 4 y 5 caracteres alfanuméricos, y no puede ser solo dígitos:
        // eso sería un documento o un teléfono, no un código.
        return $largo >= self::LARGO
            && $largo <= self::LARGO + 1
            && ! ctype_digit($cuerpo);
    }
}
