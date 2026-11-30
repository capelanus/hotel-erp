<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un rango de fechas bloqueado por una reserva externa (Booking.com u
 * otro canal), leido de un IcalFeed. fecha_fin es EXCLUSIVA (convencion
 * iCal: el DTEND es el dia de salida, la ultima noche bloqueada es
 * fecha_fin - 1 dia), igual que $salida en TarifarioService.
 */
class IcalBloqueo extends Model
{
    protected $fillable = ['ical_feed_id', 'uid', 'fecha_inicio', 'fecha_fin'];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin'    => 'date',
    ];

    public function feed(): BelongsTo
    {
        return $this->belongsTo(IcalFeed::class, 'ical_feed_id');
    }
}
