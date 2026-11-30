<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lo que vale la estancia, en asientos que solo se añaden: nunca se edita ni
 * se borra un cargo; para corregir se agrega otro (negativo si hace falta).
 */
class CargoEstancia extends Model
{
    protected $table = 'cargos_estancia';

    protected $fillable = ['estancia_id', 'usuario_id', 'concepto', 'descripcion', 'monto', 'historial_id'];

    protected $casts = ['monto' => 'decimal:2'];

    public const INICIAL    = 'inicial';     // precio acordado al hacer el check-in
    public const RENOVACION = 'renovacion';  // noches u horas añadidas
    public const EXTRA      = 'extra';       // tiempo adicional, horas, noche completa
    public const CHECKOUT   = 'checkout';    // late checkout u otros cobrados al salir
    public const TRASLADO   = 'traslado';    // saldo que pasa a otra habitación
    public const AJUSTE     = 'ajuste';      // corrección manual o de una renovación

    public const ETIQUETAS = [
        self::INICIAL    => 'Estadía',
        self::RENOVACION => 'Renovación',
        self::EXTRA      => 'Tiempo extra',
        self::CHECKOUT   => 'Cobrado al salir',
        self::TRASLADO   => 'Cambio de habitación',
        self::AJUSTE     => 'Ajuste',
    ];

    public function estancia()
    {
        return $this->belongsTo(Estancia::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->concepto] ?? ucfirst($this->concepto);
    }
}
