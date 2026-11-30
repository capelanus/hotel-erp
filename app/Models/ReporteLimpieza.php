<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporteLimpieza extends Model
{
    protected $table = 'reportes_limpieza';

    protected $fillable = [
        'empresa_id', 'tipo', 'habitacion_id', 'iniciado_por_id', 'limpiado_por_id',
        'observaciones', 'fotos', 'estado', 'completado_at', 'iniciado_at',
    ];

    protected $casts = [
        'fotos'         => 'array',
        'completado_at' => 'datetime',
        'iniciado_at'   => 'datetime',
    ];

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function iniciadoPor()
    {
        return $this->belongsTo(Usuario::class, 'iniciado_por_id');
    }

    public function limpiadoPor()
    {
        return $this->belongsTo(Usuario::class, 'limpiado_por_id');
    }
}
