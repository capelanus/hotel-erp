<?php

namespace App\Support;

/**
 * Nacionalidades que se ofrecen al tomar una reserva. Son los mismos valores
 * que guarda el formulario de check-in en clientes.nacionalidad, para que el
 * dato de la reserva pase al cliente sin traducirlo.
 */
class Nacionalidades
{
    public const LISTA = [
        'Peruana',
        'Argentina', 'Boliviana', 'Brasileña', 'Chilena', 'Colombiana', 'Cubana', 'Ecuatoriana',
        'Salvadoreña', 'Guatemalteca', 'Hondureña', 'Mexicana', 'Nicaragüense', 'Panameña',
        'Paraguaya', 'Dominicana', 'Costarricense', 'Uruguaya', 'Venezolana',
        'Canadiense', 'Estadounidense',
        'Alemana', 'Española', 'Francesa', 'Italiana', 'Holandesa', 'Británica', 'Suiza',
        'Australiana', 'China', 'Coreana', 'Japonesa', 'Israel',
        'Otra',
    ];

    /** Devuelve el valor tal como está en la lista, o null si no es uno de ellos. */
    public static function normalizar(?string $valor): ?string
    {
        $valor = trim((string) $valor);
        foreach (self::LISTA as $n) {
            if (mb_strtolower($n) === mb_strtolower($valor)) {
                return $n;
            }
        }

        return null;
    }
}
