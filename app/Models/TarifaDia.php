<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Precio de temporada para un tipo de habitación en una noche concreta.
 * Ver App\Services\TarifaDiaria para la regla de cálculo.
 */
class TarifaDia extends Model
{
    protected $table = 'tarifas_dia';

    protected $fillable = ['empresa_id', 'tipo', 'fecha', 'precio', 'actualizado_por_id'];

    protected $casts = [
        'fecha'  => 'date',
        'precio' => 'decimal:2',
    ];

    public function actualizadoPor()
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por_id');
    }
}
