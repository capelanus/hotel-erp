<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MensajeWhatsapp extends Model
{
    protected $table = 'whatsapp_mensajes';

    public const PENDIENTE = 'pendiente';
    public const ENVIADO   = 'enviado';
    public const FALLIDO   = 'fallido';

    protected $fillable = [
        'evento', 'destino', 'plantilla', 'idioma', 'parametros', 'habitacion_id', 'estancia_id',
        'estado', 'intentos', 'proximo_intento_at', 'wamid', 'ultimo_error', 'enviado_at',
    ];

    protected $casts = [
        'parametros'         => 'array',
        'proximo_intento_at' => 'datetime',
        'enviado_at'         => 'datetime',
    ];

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }
}
