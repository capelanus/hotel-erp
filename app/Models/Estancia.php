<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Taxista;
use Carbon\Carbon;

class Estancia extends Model
{
    use HasFactory;

    protected $fillable = [
        'empresa_id',
        'cliente_id',
        'habitacion_id',
        'reserva_id',
        'recepcionista_id',
        'recepcionista_checkout_id', // <- nuevo
        'checkin_fecha',
        'checkin_hora',
        'checkout_fecha',
        'checkout_hora',
        'resena_solicitada_at',
        'estado',
        'tipo_llegada',
        'num_huespedes',
        'noches',
        'metodo_pago',
        'monto_cancelado',
        'tipo_deuda',
        'monto_deuda',
        'observaciones',
        'comision_taxi',
        'taxista_id',
        'precio_primera_noche',
        'desayuno',
        'desayuno_cantidad',
        'desayuno_hora',
        'desayuno_agrandado',
        'desayuno_precio',
    ];

    protected $casts = [
        'checkin_fecha' => 'date',
        'checkout_fecha' => 'date',
        'resena_solicitada_at' => 'datetime',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function recepcionista()
    {
        return $this->belongsTo(Usuario::class, 'recepcionista_id');
    }

    public function recepcionistaCheckout()
    {
        return $this->belongsTo(Usuario::class, 'recepcionista_checkout_id');
    }

    public function taxista()
    {
        return $this->belongsTo(Taxista::class);
    }

    public function reserva()
    {
        return $this->belongsTo(Reserva::class);
    }

    /** Todos los pagos de la estancia, incluidos los abonos traídos de la reserva. */
    public function pagos()
    {
        return $this->hasMany(Pago::class)->withoutGlobalScope(Pago::SCOPE_CAJA)->orderBy('created_at');
    }

    public function migracion()
    {
        return $this->hasOne(MigRegistroHuesped::class);
    }

    public function recalcularTotalPagado(): void
    {
        $total = $this->pagos()->sum('monto');
        $this->updateQuietly([
            'monto_cancelado' => $total,
            'metodo_pago'     => $this->pagos()->oldest()->value('metodo_pago'),
        ]);
        $this->recalcularDeuda();
    }

    /* ── Cuenta: cargos frente a pagos ──────────────────────────────
       La deuda ya no se escribe a mano: es lo que vale la estancia menos
       lo que se pagó, por cualquier vía. monto_deuda/tipo_deuda guardan
       una copia de ese saldo para las vistas que ya los leen. */

    public function cargos()
    {
        return $this->hasMany(CargoEstancia::class)->orderBy('id');
    }

    public function tieneCuenta(): bool
    {
        return $this->cargos()->exists();
    }

    /** Deuda tal como está guardada: positiva si debe el huésped, negativa si debe el hotel. */
    public function deudaConSigno(): float
    {
        $monto = (float) ($this->monto_deuda ?? 0);

        return match ($this->tipo_deuda) {
            'cliente_debe' => $monto,
            'hotel_debe'   => -$monto,
            default        => 0.0,
        };
    }

    /**
     * Abre la cuenta con lo que vale la estadía. Sin total, se toma lo ya
     * pagado más la deuda declarada en el check-in, así el saldo resultante
     * es exactamente el que recepción indicó.
     */
    public function abrirCuenta(?float $total = null, string $descripcion = 'Estadía acordada al check-in'): void
    {
        if ($this->tieneCuenta()) {
            return;
        }
        $total ??= (float) $this->pagos()->sum('monto') + $this->deudaConSigno();
        $this->cargar($total, CargoEstancia::INICIAL, $descripcion);
    }

    public function cargar(float $monto, string $concepto, ?string $descripcion = null, ?int $historialId = null): CargoEstancia
    {
        $cargo = $this->cargos()->create([
            'usuario_id'   => \Illuminate\Support\Facades\Auth::id(),
            'concepto'     => $concepto,
            'descripcion'  => $descripcion,
            'monto'        => round($monto, 2),
            'historial_id' => $historialId,
        ]);
        $this->recalcularDeuda();

        return $cargo;
    }

    public function totalCargos(): float
    {
        return (float) $this->cargos()->sum('monto');
    }

    /** Positivo: debe el huésped. Negativo: debe el hotel. Null si la estancia no tiene cuenta. */
    public function saldo(): ?float
    {
        if (! $this->tieneCuenta()) {
            return null;
        }

        return round($this->totalCargos() - (float) $this->pagos()->sum('monto'), 2);
    }

    public function recalcularDeuda(): void
    {
        $saldo = $this->saldo();
        if ($saldo === null) {
            return; // estancia sin cuenta: la deuda se sigue llevando a mano
        }
        $this->updateQuietly([
            'monto_deuda' => $saldo == 0 ? null : abs($saldo),
            'tipo_deuda'  => $saldo > 0 ? 'cliente_debe' : ($saldo < 0 ? 'hotel_debe' : null),
        ]);
    }

    /** Precio de una noche para sugerir el cobro diario. */
    public function precioNocheReferencia(): float
    {
        $precio = (float) ($this->reserva?->precio_noche ?? 0);
        if ($precio <= 0) {
            $precio = (float) ($this->habitacion?->precio_noche ?? 0);
        }

        return $precio;
    }

    /**
     * Hasta qué mañana alcanza lo pagado, para el huésped que paga noche a
     * noche. Se reparte lo pagado en proporción al valor de la estadía:
     * con S/ 240 pagados de S/ 400 por 5 noches desde el 07/10, cubre 3
     * noches y está pagado hasta el 10/10. Null si no aplica.
     */
    public function pagadoHasta(): ?Carbon
    {
        if ($this->tipo_llegada === 'horas' || ! $this->checkin_fecha) {
            return null;
        }
        $total = $this->totalCargos();
        $noches = (int) $this->noches;
        if ($total <= 0 || $noches < 1) {
            return null;
        }
        $pagado = (float) $this->pagos()->sum('monto');
        $cubiertas = (int) floor($noches * min(1, $pagado / $total) + 0.0001);

        return Carbon::parse($this->checkin_fecha)->startOfDay()->addDays($cubiertas);
    }
}
