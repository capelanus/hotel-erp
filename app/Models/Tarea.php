<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tarea extends Model
{
    protected $fillable = ['empresa_id', 'usuario_id', 'titulo', 'descripcion', 'tipo', 'turno', 'orden', 'activa'];
    protected $casts    = ['activa' => 'boolean'];

    /** Momento del turno en que se hace la tarea. */
    public const TIPOS = [
        'al_llegar'     => 'Al llegar',
        'durante_turno' => 'Durante el turno',
        'al_cerrar'     => 'Antes de entregar el turno',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function completaciones()
    {
        return $this->hasMany(TareaCompletacion::class);
    }
}
