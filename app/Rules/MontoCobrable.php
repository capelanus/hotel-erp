<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Un cobro es 0 (no se cobró nada) o al menos S/ 1. Los importes simbólicos
 * tipo S/ 0.01 se usaban para "cerrar" una estancia sin cobrar de verdad, y
 * ensucian la caja sin dejar explicación.
 */
class MontoCobrable implements ValidationRule
{
    public function __construct(private float $minimo = 1.0)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $monto = (float) $value;

        if ($monto > 0 && $monto < $this->minimo) {
            $fail('Un cobro de S/ ' . number_format($monto, 2) . ' no es un importe real. '
                . 'Si no se cobró nada deja el monto en 0; si fue una cortesía, anótalo en las notas.');
        }
    }
}
