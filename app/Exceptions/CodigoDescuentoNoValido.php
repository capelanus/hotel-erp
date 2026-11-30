<?php

namespace App\Exceptions;

use RuntimeException;

/** El código de descuento no existe, ya se usó, venció o fue anulado. El mensaje es para el huésped. */
class CodigoDescuentoNoValido extends RuntimeException
{
}
