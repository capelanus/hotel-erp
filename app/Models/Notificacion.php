<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $fillable = ['empresa_id', 'tipo', 'mensaje', 'habitacion_id', 'leida'];

    public static function crear(string $tipo, string $mensaje, ?int $habitacionId = null): void
    {
        static::create([
            'empresa_id'    => 1,
            'tipo'          => $tipo,
            'mensaje'       => $mensaje,
            'habitacion_id' => $habitacionId,
            'leida'         => false,
        ]);
    }

    public static function noLeidas(): int
    {
        return static::where('empresa_id', 1)->where('leida', false)->count();
    }
}
