<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una reserva de Sala de Eventos. La sala es una sola: dos reservas vivas no
 * pueden solaparse (lo comprueba CasaLlamaAgenda::solapada()).
 */
class CasaLlamaReserva extends Model
{
    use HasFactory;

    protected $table = 'casa_llama_reservas';

    public const ESTADO_SOLICITADA = 'solicitada';
    public const ESTADO_CONFIRMADA = 'confirmada';
    public const ESTADO_REALIZADA  = 'realizada';
    public const ESTADO_CANCELADA  = 'cancelada';

    /** Estados que ocupan la sala. Una cancelada deja libre el hueco. */
    public const ESTADOS_VIVOS = [self::ESTADO_SOLICITADA, self::ESTADO_CONFIRMADA, self::ESTADO_REALIZADA];

    protected $fillable = [
        'empresa_id', 'fecha', 'hora_inicio', 'hora_fin',
        'titulo', 'tipo_evento', 'facilitador', 'telefono', 'email', 'documento_cliente', 'cliente_id', 'personas',
        'coffee_break', 'coffee_total', 'modalidad', 'horas', 'horas_cobradas', 'horas_bonificadas', 'habitaciones_acreditadas',
        'precio_hora', 'total', 'adelanto', 'metodo_pago',
        'estado', 'notas', 'created_by',
    ];

    protected $casts = [
        'fecha'                    => 'date',
        'horas'                    => 'decimal:1',
        'horas_cobradas'           => 'decimal:1',
        'horas_bonificadas'        => 'decimal:1',
        'precio_hora'              => 'decimal:2',
        'coffee_total'             => 'decimal:2',
        'total'                    => 'decimal:2',
        'adelanto'                 => 'decimal:2',
        'habitaciones_acreditadas' => 'integer',
        'personas'                 => 'integer',
    ];

    /* ── Relaciones ─────────────────────────────────────────────── */

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function creadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(CasaLlamaPago::class, 'reserva_id')->orderBy('fecha')->orderBy('id');
    }

    /** Recalcula `adelanto` como la suma de los pagos vigentes. */
    public function sincronizarCobrado(): void
    {
        $this->forceFill(['adelanto' => (float) $this->pagos()->vigentes()->sum('monto')])->save();
    }

    /* ── Scopes ─────────────────────────────────────────────────── */

    public function scopeVivas($query)
    {
        return $query->whereIn('estado', self::ESTADOS_VIVOS);
    }

    public function scopeEntre($query, Carbon $desde, Carbon $hasta)
    {
        return $query->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()]);
    }

    /* ── Ayudas de presentación ─────────────────────────────────── */

    public function tipoEventoLabel(): string
    {
        return config('casallama.tipos_evento')[$this->tipo_evento] ?? ucfirst((string) $this->tipo_evento);
    }

    public function modalidadLabel(): string
    {
        return config('casallama.modalidades')[$this->modalidad] ?? $this->modalidad;
    }

    public function coffeeLabel(): ?string
    {
        return $this->coffee_break
            ? (config('casallama.coffee')[$this->coffee_break]['label'] ?? $this->coffee_break)
            : null;
    }

    public function estadoLabel(): string
    {
        return config('casallama.estados')[$this->estado] ?? $this->estado;
    }

    /** "14:00 – 18:00" */
    public function franja(): string
    {
        return substr((string) $this->hora_inicio, 0, 5) . ' – ' . substr((string) $this->hora_fin, 0, 5);
    }

    public function saldo(): float
    {
        return round((float) $this->total - (float) $this->adelanto, 2);
    }

    /** Quién puede ver dinero, contactos y editar: administración del hostal y de Sala de Eventos. */
    public static function administraCasaLlama(?Usuario $u): bool
    {
        return in_array($u?->rol, Usuario::ROLES_CASA_LLAMA, true);
    }
}
