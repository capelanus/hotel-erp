<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reparacion extends Model
{
    protected $table = 'reparaciones';

    protected $fillable = [
        'empresa_id',
        'habitacion_id',
        'descripcion',
        'prioridad',
        'estado',
        'reportado_por_id',
        'resuelto_por_id',
        'notas_resolucion',
        'resuelto_at',
    ];

    protected $casts = [
        'resuelto_at' => 'datetime',
    ];

    public static array $prioridades = [
        'baja'  => ['label' => 'Baja',  'color' => '#1e5c38', 'bg' => '#d6f0e2'],
        'media' => ['label' => 'Media', 'color' => '#7a5800', 'bg' => '#fef4cc'],
        'alta'  => ['label' => 'Alta',  'color' => '#8c2240', 'bg' => '#fce4ec'],
    ];

    public function habitacion(): BelongsTo
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function reportadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'reportado_por_id');
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'resuelto_por_id');
    }
}
