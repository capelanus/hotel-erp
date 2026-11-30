<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un feed de calendario externo (iCal) por tipo de habitacion, tipicamente
 * el export de "Sincronizar calendarios" de Booking.com. bloqueos() son
 * los rangos de fechas ya reservadas por ese canal, sincronizados por
 * App\Console\Commands\SyncIcalFeeds.
 */
class IcalFeed extends Model
{
    protected $fillable = ['tipo', 'url', 'activo', 'ultimo_intento_at', 'ultima_sync_ok_at', 'ultimo_error'];

    protected $casts = [
        'activo'            => 'boolean',
        'ultimo_intento_at' => 'datetime',
        'ultima_sync_ok_at' => 'datetime',
    ];

    public function bloqueos(): HasMany
    {
        return $this->hasMany(IcalBloqueo::class);
    }
}
