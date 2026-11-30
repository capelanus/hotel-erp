<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngresoCaja extends Model
{
    protected $table = 'ingresos_caja';

    protected $fillable = ['empresa_id', 'usuario_id', 'descripcion', 'monto'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
