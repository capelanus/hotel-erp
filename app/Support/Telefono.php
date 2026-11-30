<?php

namespace App\Support;

class Telefono
{
    /**
     * Normaliza un teléfono escrito a mano a E.164 (+51999888777).
     * Devuelve null si no hay nada utilizable.
     */
    public static function normalizar(?string $raw, ?string $pais = null): ?string
    {
        $pais = $pais ?? (string) config('reservas.telefono_pais', '51');
        $raw  = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $conMas  = str_starts_with($raw, '+');
        $digitos = preg_replace('/\D+/', '', $raw);
        if ($digitos === '') {
            return null;
        }

        if (str_starts_with($digitos, '00')) {
            $digitos = substr($digitos, 2);
            $conMas  = true;
        }

        if ($conMas) {
            return '+' . $digitos;
        }

        // Móvil peruano: 9 dígitos que empiezan en 9.
        if (strlen($digitos) === 9 && $digitos[0] === '9') {
            return '+' . $pais . $digitos;
        }
        // Ya trae el código de país sin "+".
        if (strlen($digitos) === 11 && str_starts_with($digitos, $pais)) {
            return '+' . $digitos;
        }
        // Fijo de Lima (7 dígitos): +51 1 XXXXXXX.
        if (strlen($digitos) === 7 && $pais === '51') {
            return '+511' . $digitos;
        }

        return '+' . $digitos;
    }

    public static function esValido(?string $e164): bool
    {
        return $e164 !== null && preg_match('/^\+[1-9]\d{6,14}$/', $e164) === 1;
    }

    /** Últimos 9 dígitos, para comparar números escritos de distintas formas. */
    public static function sufijo(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if (strlen($d) < 6) {
            return null;
        }
        return substr($d, -9);
    }

    public static function paraWhatsapp(?string $e164): ?string
    {
        return $e164 ? ltrim($e164, '+') : null;
    }
}
