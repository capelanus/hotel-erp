<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservaTaxista extends Model
{
    protected $table    = 'reservas_taxista';
    protected $fillable = ['empresa_id', 'taxista_id', 'habitacion_tipo', 'num_huespedes', 'notas', 'estado'];

    public function taxista()
    {
        return $this->belongsTo(Taxista::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }
}
