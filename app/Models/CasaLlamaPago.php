<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un cobro de Sala de Eventos. No se borra: se anula con motivo. */
class CasaLlamaPago extends Model
{
    protected $table = 'casa_llama_pagos';

    public const METODOS = [
        'yape_plin'     => 'Yape / Plin',
        'transferencia' => 'Transferencia',
        'efectivo'      => 'Efectivo',
        'pos'           => 'POS / Tarjeta',
        'otro'          => 'Otro',
    ];

    public const CONCEPTOS = [
        'adelanto' => 'Adelanto',
        'saldo'    => 'Saldo',
        'extra'    => 'Extra (coffee, montaje…)',
        'otro'     => 'Otro',
    ];

    protected $fillable = [
        'reserva_id', 'fecha', 'monto', 'metodo', 'concepto', 'referencia', 'notas',
        'usuario_id', 'anulado_at', 'anulado_motivo',
    ];

    protected $casts = [
        'fecha'      => 'date',
        'monto'      => 'decimal:2',
        'anulado_at' => 'datetime',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(CasaLlamaReserva::class, 'reserva_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function scopeVigentes($q)
    {
        return $q->whereNull('anulado_at');
    }

    public function metodoLabel(): string
    {
        return self::METODOS[$this->metodo] ?? $this->metodo;
    }

    public function conceptoLabel(): string
    {
        return self::CONCEPTOS[$this->concepto] ?? $this->concepto;
    }
}
