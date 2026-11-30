<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Reserva extends Model
{
    protected $table = 'reservas';

    /** Valor histórico de `origen` para reservas de recepción sin origen declarado. */
    public const ORIGEN_LEGADO = 'admin';

    protected $fillable = [
        'empresa_id', 'habitacion_id', 'tipo_habitacion', 'cliente_id', 'atendido_por_id',
        'nombre_huesped', 'telefono_huesped', 'email_huesped', 'documento_huesped', 'nacionalidad_huesped', 'num_pax',
        'fecha_reserva', 'hora_reserva', 'fecha_llegada', 'hora_llegada',
        'noches', 'precio_noche', 'precio_primera_noche', 'total', 'adelanto', 'metodo_adelanto',
        'codigo_descuento_id', 'descuento_porcentaje', 'descuento_monto',
        'early_checkin_cobro', 'recargo_ventana', 'notas_huesped', 'estado', 'estancia_id',
        'origen', 'token_confirmacion', 'ical_uid', 'codigo',
        'fecha_limite_adelanto', 'proximo_seguimiento_at', 'recordada_at',
        'no_show_at', 'cancelada_at', 'motivo_cancelacion',
    ];

    /** Origen de las reservas que entran solas por el calendario de Booking. */
    public const ORIGEN_BOOKING = 'booking';

    protected $casts = [
        'fecha_reserva'          => 'date',
        'fecha_llegada'          => 'date',
        'fecha_limite_adelanto'  => 'datetime',
        'proximo_seguimiento_at' => 'datetime',
        'recordada_at'           => 'datetime',
        'no_show_at'             => 'datetime',
        'cancelada_at'           => 'datetime',
        'recargo_ventana'        => 'decimal:2',
    ];

    /**
     * El código se asigna aquí y no en cada controlador porque las reservas
     * nacen por seis caminos distintos (web, recepción, Booking por iCal, la
     * API, los tests, los seeders) y todas tienen que poder entregar un
     * voucher al huésped.
     */
    protected static function booted(): void
    {
        static::creating(function (Reserva $reserva) {
            if (! $reserva->codigo) {
                $reserva->codigo = \App\Support\CodigoReserva::generar();
            }
        });
    }

    /** Busca por código tecleado con o sin prefijo: "LL-4K7Q", "4k7q", "ll 4k7q". */
    public function scopePorCodigo($query, ?string $texto)
    {
        return $query->where('codigo', \App\Support\CodigoReserva::normalizar($texto) ?? '');
    }

    /* ── Relaciones ─────────────────────────────────────────────── */

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function atendidoPor()
    {
        return $this->belongsTo(Usuario::class, 'atendido_por_id');
    }

    public function estancia()
    {
        return $this->belongsTo(Estancia::class);
    }

    public function codigoDescuento()
    {
        return $this->belongsTo(CodigoDescuento::class);
    }

    public function abonos()
    {
        return $this->hasMany(AbonoReserva::class)->orderBy('created_at');
    }

    public function transiciones()
    {
        return $this->hasMany(ReservaTransicion::class)->orderBy('created_at')->orderBy('id');
    }

    public function seguimientos()
    {
        return $this->hasMany(ReservaSeguimiento::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /* ── Estado ─────────────────────────────────────────────────── */

    public function estadoEnum(): EstadoReserva
    {
        return EstadoReserva::from($this->estado);
    }

    public function esActiva(): bool
    {
        return $this->estadoEnum()->esActiva();
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estado', EstadoReserva::activos());
    }

    public function scopeNoCanceladas($query)
    {
        return $query->whereIn('estado', EstadoReserva::noCancelados());
    }

    /** Entró por el iCal de un canal externo: no hay a quién cobrarle ni a quién escribirle. */
    public function esDeCanalExterno(): bool
    {
        return $this->origen === self::ORIGEN_BOOKING || $this->ical_uid !== null;
    }

    /** Reservas gestionadas por el hotel (excluye las que trae el canal externo). */
    public function scopePropias($query)
    {
        return $query->whereNull('ical_uid')->where(function ($q) {
            $q->whereNull('origen')->orWhere('origen', '!=', self::ORIGEN_BOOKING);
        });
    }

    /**
     * Reservas que descuentan disponibilidad ahora mismo: confirmadas y
     * recordadas siempre; las solicitadas solo mientras no venza su plazo
     * de adelanto (pasado el plazo liberan el cupo, pero NO se cancelan
     * solas: quedan en la bandeja "Sin adelanto" para que recepción decida).
     */
    public function scopeBloqueanCupo($query, ?Carbon $ahora = null)
    {
        $ahora ??= Carbon::now('America/Lima');

        return $query->where(function ($q) use ($ahora) {
            $q->whereIn('estado', [EstadoReserva::Confirmada->value, EstadoReserva::Recordada->value])
              ->orWhere(function ($q2) use ($ahora) {
                  $q2->where('estado', EstadoReserva::Solicitada->value)
                     ->where(function ($q3) use ($ahora) {
                         $q3->whereNull('fecha_limite_adelanto')
                            ->orWhere('fecha_limite_adelanto', '>', $ahora);
                     });
              });
        });
    }

    public function origenLabel(): string
    {
        if ($this->origen === self::ORIGEN_LEGADO || ! $this->origen) {
            return 'Sin origen (antiguo)';
        }
        return config('reservas.origenes')[$this->origen] ?? ucfirst($this->origen);
    }

    /* ── Fechas ─────────────────────────────────────────────────── */

    public function getFechaSalidaAttribute(): Carbon
    {
        return $this->fecha_llegada->copy()->addDays(max(1, (int) $this->noches));
    }

    public function getLlegadaAtAttribute(): Carbon
    {
        return Carbon::parse($this->fecha_llegada->format('Y-m-d') . ' ' . ($this->hora_llegada ?: '13:00:00'), 'America/Lima');
    }

    /* ── Dinero ─────────────────────────────────────────────────── */

    public function getTotalAbonadoAttribute(): float
    {
        // Abonos individuales si existen, si no el adelanto legacy
        $sumaAbonos = (float) $this->abonos->sum('monto');
        return $sumaAbonos > 0 ? $sumaAbonos : (float) $this->adelanto;
    }

    public function getPorPagarAttribute(): float
    {
        return max(0, (float) $this->total + (float) ($this->early_checkin_cobro ?? 0) - $this->total_abonado);
    }

    public function getCancelacionGratuitaHastaAttribute(): Carbon
    {
        return $this->llegada_at->copy()->subHours(24);
    }

    public function puedeCancelarGratis(): bool
    {
        return now()->lt($this->cancelacion_gratuita_hasta);
    }

    /** @deprecated nombre con errata, conservado por compatibilidad de vistas. */
    public function puedeCangelarGratis(): bool
    {
        return $this->puedeCancelarGratis();
    }

    public function getHoraLlegadaFormateadaAttribute(): string
    {
        return Carbon::parse($this->hora_llegada)->format('h:i A');
    }

    public function getHoraReservaFormateadaAttribute(): string
    {
        return Carbon::parse($this->hora_reserva)->format('h:i A');
    }
}
