<?php

namespace App\Rules;

use App\Support\Nombre;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El nombre tiene que identificar a una persona: con "HUESPED", un DNI pegado
 * en el campo o "xxx" no se puede armar el registro de huéspedes que exige
 * Migraciones, ni reconocer al cliente cuando vuelve.
 */
class NombreDeHuesped implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Nombre::esSospechoso(is_string($value) ? $value : null)) {
            $fail('Escribe el nombre y apellido del huésped tal como figura en su documento '
                . '(no vale "huésped", el número de documento ni abreviaturas).');
        }
    }
}
