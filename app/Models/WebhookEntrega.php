<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEntrega extends Model
{
    protected $table = 'webhook_entregas';

    public const PENDIENTE = 'pendiente';
    public const ENVIADO   = 'enviado';
    public const FALLIDO   = 'fallido';

    /** Espera antes de cada reintento, en segundos. Agotada la lista, se marca fallido. */
    public const ESPERAS = [60, 300, 900, 3600, 21600];

    protected $fillable = [
        'uuid', 'evento', 'reserva_id', 'payload', 'estado',
        'intentos', 'respuesta_http', 'ultimo_error', 'proximo_intento_at', 'enviado_at',
    ];

    protected $casts = [
        'payload'            => 'array',
        'proximo_intento_at' => 'datetime',
        'enviado_at'         => 'datetime',
    ];

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function scopePorEnviar($query)
    {
        return $query->where('estado', self::PENDIENTE)
            ->where(fn ($q) => $q->whereNull('proximo_intento_at')->orWhere('proximo_intento_at', '<=', now()))
            ->orderBy('id');
    }

    public function intentosRestantes(): int
    {
        return max(0, count(self::ESPERAS) - $this->intentos);
    }
}
