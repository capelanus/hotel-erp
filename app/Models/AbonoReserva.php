<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbonoReserva extends Model
{
    protected $table = 'abonos_reserva';

    public const DESTINO_ESTANCIA   = 'estancia';
    public const DESTINO_NO_SHOW    = 'no_show';
    public const DESTINO_CON_CARGO  = 'cancelacion_con_cargo';
    public const DESTINO_DEVUELTO   = 'devuelto';

    /**
     * El adelanto pasó a ser una noche guardada: el huésped no vino, no se le
     * devolvió nada y el hotel le debe una estadía hasta la fecha de
     * vencimiento. La plata sigue siendo del hotel pero con una deuda en
     * servicio encima, así que no es ni devolución ni retención.
     */
    public const DESTINO_NOCHE_GUARDADA = 'noche_guardada';

    public const DESTINOS = [
        self::DESTINO_ESTANCIA       => 'Aplicado a la estadía',
        self::DESTINO_NO_SHOW        => 'Retenido por no-show',
        self::DESTINO_CON_CARGO      => 'Retenido por cancelación',
        self::DESTINO_DEVUELTO       => 'Devuelto al huésped',
        self::DESTINO_NOCHE_GUARDADA => 'Convertido en noche guardada',
    ];

    protected $fillable = ['reserva_id', 'usuario_id', 'monto', 'metodo_pago', 'notas', 'destino', 'destino_at', 'pago_id'];

    protected $casts = [
        'destino_at' => 'datetime',
    ];

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function pago()
    {
        return $this->belongsTo(Pago::class)->withoutGlobalScope(Pago::SCOPE_CAJA);
    }

    public function destinoLabel(): ?string
    {
        return $this->destino ? (self::DESTINOS[$this->destino] ?? $this->destino) : null;
    }

    public function scopeSinDestino($query)
    {
        return $query->whereNull('destino');
    }
}
