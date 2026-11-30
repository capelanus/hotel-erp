<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Override manual de visibilidad por tipo de habitacion en la web de
 * marketing (mihostal.example.com), independiente del stock real. Un
 * admin puede ocultar un tipo aunque tenga habitaciones vendibles (p.ej.
 * en renovacion) sin tocar el estado de las habitaciones en el ERP.
 */
class WebTipoOverride extends Model
{
    protected $fillable = ['tipo', 'oculto', 'actualizado_por'];

    protected $casts = [
        'oculto' => 'boolean',
    ];
}
