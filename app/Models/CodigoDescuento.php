<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** Código de descuento de un solo uso para reservas web. */
class CodigoDescuento extends Model
{
    protected $table = 'codigos_descuento';

    protected $fillable = [
        'empresa_id', 'codigo', 'porcentaje', 'nota', 'vence_el', 'creado_por_id',
        'usado_at', 'reserva_id', 'anulado_at', 'anulado_por_id',
    ];

    protected $casts = [
        'porcentaje' => 'decimal:2',
        'vence_el'   => 'date',
        'usado_at'   => 'datetime',
        'anulado_at' => 'datetime',
    ];

    public const DISPONIBLE = 'disponible';
    public const USADO      = 'usado';
    public const VENCIDO    = 'vencido';
    public const ANULADO    = 'anulado';

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    public function creadoPor()
    {
        return $this->belongsTo(Usuario::class, 'creado_por_id');
    }

    public function estado(?Carbon $hoy = null): string
    {
        $hoy ??= Carbon::today('America/Lima');

        return match (true) {
            $this->anulado_at !== null                              => self::ANULADO,
            $this->usado_at !== null                                => self::USADO,
            $this->vence_el !== null && $this->vence_el->lt($hoy)   => self::VENCIDO,
            default                                                 => self::DISPONIBLE,
        };
    }

    public function sirve(): bool
    {
        return $this->estado() === self::DISPONIBLE;
    }

    /** Cuánto se descuenta de un total, redondeado al céntimo. */
    public function descuentoSobre(float $total): float
    {
        return round($total * (float) $this->porcentaje / 100, 2);
    }

    /** "20 %" sin decimales cuando el porcentaje es entero. */
    public function porcentajeTexto(): string
    {
        $p = (float) $this->porcentaje;

        return (fmod($p, 1.0) == 0.0 ? number_format($p, 0) : number_format($p, 2)) . ' %';
    }
}
