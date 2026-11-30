<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class NocheGuardada extends Model
{
    protected $table = 'noches_guardadas';

    public const DISPONIBLE = 'disponible';
    public const USADA      = 'usada';
    public const VENCIDA    = 'vencida';
    public const ANULADA    = 'anulada';

    /** Tope de vigencia que fijó el hotel. */
    public const DIAS_MAXIMOS = 45;

    /** A partir de aquí se avisa en Hoy para que no se pierda. */
    public const DIAS_AVISO = 7;

    protected $fillable = [
        'empresa_id', 'cliente_id', 'nombre_huesped', 'telefono_huesped', 'documento_huesped',
        'noches', 'monto', 'motivo', 'metodo_pago_origen',
        'estancia_origen_id', 'reserva_origen_id', 'creada_por_id',
        'vence_at', 'estado',
        'usada_en_estancia_id', 'pago_id', 'usada_por_id', 'usada_at', 'cierre_motivo',
    ];

    protected $casts = [
        'vence_at' => 'date',
        'usada_at' => 'datetime',
        'monto'    => 'decimal:2',
    ];

    /* ── Relaciones ─────────────────────────────────────────────── */

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function estanciaOrigen()
    {
        return $this->belongsTo(Estancia::class, 'estancia_origen_id');
    }

    public function reservaOrigen()
    {
        return $this->belongsTo(Reserva::class, 'reserva_origen_id');
    }

    public function usadaEnEstancia()
    {
        return $this->belongsTo(Estancia::class, 'usada_en_estancia_id');
    }

    public function creadaPor()
    {
        return $this->belongsTo(Usuario::class, 'creada_por_id');
    }

    public function usadaPor()
    {
        return $this->belongsTo(Usuario::class, 'usada_por_id');
    }

    /* ── Estado ─────────────────────────────────────────────────── */

    public function scopeDisponibles($query)
    {
        return $query->where('estado', self::DISPONIBLE);
    }

    /** Disponibles que caducan dentro de N días (incluye las que ya caducaron sin barrer). */
    public function scopePorVencer($query, int $dias = self::DIAS_AVISO)
    {
        return $query->disponibles()
            ->whereDate('vence_at', '<=', Carbon::today('America/Lima')->addDays($dias));
    }

    public function estaDisponible(): bool
    {
        return $this->estado === self::DISPONIBLE && ! $this->caducada();
    }

    /** La fecha ya pasó, aunque el barrido nocturno todavía no la haya marcado. */
    public function caducada(): bool
    {
        return $this->vence_at->lt(Carbon::today('America/Lima'));
    }

    /** Días que quedan; negativo si ya se pasó. */
    public function diasRestantes(): int
    {
        return (int) Carbon::today('America/Lima')->diffInDays($this->vence_at, false);
    }

    public function estadoLabel(): string
    {
        return match ($this->estado) {
            self::DISPONIBLE => $this->caducada() ? 'Vencida' : 'Disponible',
            self::USADA      => 'Usada',
            self::VENCIDA    => 'Vencida',
            self::ANULADA    => 'Anulada',
            default          => ucfirst($this->estado),
        };
    }

    /** @return array{bg:string,c:string,b:string} */
    public function color(): array
    {
        if ($this->estado === self::DISPONIBLE && ! $this->caducada()) {
            return $this->diasRestantes() <= self::DIAS_AVISO
                ? ['bg' => '#FEF4CC', 'c' => '#7a5800', 'b' => '#D4AA6E']
                : ['bg' => '#d6f0e2', 'c' => '#1e5c38', 'b' => '#b0ddc4'];
        }

        return match ($this->estado) {
            self::USADA   => ['bg' => '#d4e6f7', 'c' => '#1a3d6e', 'b' => '#8bb8e8'],
            self::ANULADA => ['bg' => '#f3e8ee', 'c' => '#6b4a5a', 'b' => '#dcc6d0'],
            default       => ['bg' => '#EDE3D4', 'c' => '#4A3728', 'b' => '#DDD0C0'],
        };
    }
}
