<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    protected $fillable = ['empresa_id', 'usuario_id', 'recibido_por_id', 'taxista_id', 'categoria', 'descripcion', 'monto', 'metodo_pago', 'fecha'];

    protected $casts = ['fecha' => 'date'];

    /**
     * Efectivo que recepción entrega a administración ("Mario se llevó el
     * efectivo del turno tarde"). Sale del cajón, pero NO es un gasto: no
     * resta del ingreso neto ni aparece en los totales de gastos.
     *
     * Por eso el scope global lo deja fuera de toda consulta de Gasto (igual
     * que Pago::SCOPE_CAJA con los pagos que no movieron caja) y el cuadre
     * del cajón lo resta aparte, con Gasto::entregas().
     */
    public const ENTREGA = 'entrega_efectivo';
    public const SCOPE_SIN_ENTREGAS = 'sin_entregas';

    protected static function booted(): void
    {
        static::addGlobalScope(self::SCOPE_SIN_ENTREGAS, function (Builder $q) {
            $q->where(fn ($w) => $w->whereNull('categoria')->orWhere('categoria', '!=', self::ENTREGA));
        });
    }

    /** Solo las entregas de efectivo a administración. */
    public static function entregas(): Builder
    {
        return static::withoutGlobalScope(self::SCOPE_SIN_ENTREGAS)->where('categoria', self::ENTREGA);
    }

    public function esEntrega(): bool
    {
        return $this->categoria === self::ENTREGA;
    }

    /** /gastos/{gasto} también tiene que encontrar una entrega para poder borrarla. */
    public function resolveRouteBinding($value, $field = null)
    {
        return static::withoutGlobalScope(self::SCOPE_SIN_ENTREGAS)->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    public function recibidoPor()
    {
        return $this->belongsTo(Usuario::class, 'recibido_por_id');
    }

    /** Medios con que se puede pagar un gasto. Solo el efectivo sale del cajón. */
    public const METODOS = [
        'efectivo'  => 'Efectivo',
        'yape_plin' => 'Yape / Plin',
    ];

    public function esEfectivo(): bool
    {
        return ($this->metodo_pago ?? 'efectivo') === 'efectivo';
    }

    public function metodoLabel(): string
    {
        return self::METODOS[$this->metodo_pago ?? 'efectivo'] ?? (string) $this->metodo_pago;
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public static $categorias = [
        'comision_taxi' => 'Comisión taxi',
        'sueldo'        => 'Sueldo',
        'mercaderia'    => 'Compra de mercadería',
        'limpieza'      => 'Productos de limpieza',
        'mantenimiento' => 'Mantenimiento',
        'transporte'    => 'Transporte',
        'devolucion_reserva' => 'Devolución de adelanto de reserva',
        'otros'         => 'Otros',
    ];

    public function taxista()
    {
        return $this->belongsTo(Taxista::class);
    }
}
