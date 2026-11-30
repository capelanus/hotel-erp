<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservaTransicion extends Model
{
    protected $table = 'reserva_transiciones';

    public $timestamps = false;

    protected $fillable = ['reserva_id', 'de', 'a', 'usuario_id', 'motivo', 'meta', 'created_at'];

    protected $casts = [
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
}
