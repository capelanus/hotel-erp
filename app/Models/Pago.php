<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos_estancia';

    /**
     * Pago que reproduce en la estancia un abono cobrado antes, en la reserva.
     * Ese dinero ya entró a caja cuando se cobró el abono, así que estos pagos
     * quedan fuera de todos los reportes de caja/turno (ver scope 'caja') y
     * solo cuentan para la cuenta del huésped y monto_cancelado.
     */
    public const TIPO_ABONO_RESERVA = 'abono_reserva';

    /** Noche que el huésped ya había pagado y se le guardó para después. */
    public const TIPO_NOCHE_GUARDADA = 'noche_guardada';

    /**
     * Pagos que NO son dinero entrando: reproducen plata cobrada en otro
     * momento. Se excluyen de caja para no contarla dos veces.
     */
    public const TIPOS_FUERA_DE_CAJA = [self::TIPO_ABONO_RESERVA, self::TIPO_NOCHE_GUARDADA];

    public const SCOPE_CAJA = 'caja';

    protected $fillable = [
        'estancia_id',
        'recepcionista_id',
        'metodo_pago',
        'monto',
        'tipo',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(self::SCOPE_CAJA, function (Builder $q) {
            $q->where(fn (Builder $w) => $w->whereNull('tipo')->orWhereNotIn('tipo', self::TIPOS_FUERA_DE_CAJA));
        });
    }

    /** Incluye los pagos que reproducen dinero cobrado en otro momento. */
    public function scopeConAbonosReserva(Builder $q): Builder
    {
        return $q->withoutGlobalScope(self::SCOPE_CAJA);
    }

    public function esAbonoReserva(): bool
    {
        return $this->tipo === self::TIPO_ABONO_RESERVA;
    }

    public function esNocheGuardada(): bool
    {
        return $this->tipo === self::TIPO_NOCHE_GUARDADA;
    }

    public function entraEnCaja(): bool
    {
        return ! in_array($this->tipo, self::TIPOS_FUERA_DE_CAJA, true);
    }

    public function estancia(): BelongsTo
    {
        return $this->belongsTo(Estancia::class);
    }

    public function recepcionista(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'recepcionista_id');
    }
}
