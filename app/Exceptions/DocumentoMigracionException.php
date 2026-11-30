<?php

namespace App\Exceptions;

use Exception;

/**
 * Se lanza cuando el documento del huésped no puede procesarse: formato no
 * soportado, o no se logra bajar de 1 MB tras aplicar todo el pipeline de
 * compresión (§6 de la especificación). Nunca se trunca en silencio.
 */
class DocumentoMigracionException extends Exception
{
}
