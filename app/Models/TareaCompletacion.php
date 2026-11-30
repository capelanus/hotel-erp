<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TareaCompletacion extends Model
{
    protected $table    = 'tarea_completaciones';
    protected $fillable = ['tarea_id', 'usuario_id', 'turno_id', 'fecha_negocio'];

    public function tarea()
    {
        return $this->belongsTo(Tarea::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
}
