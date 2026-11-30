<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Carbon\Carbon;

class MigRegistroHuesped extends Model
{
    protected $table = 'mig_registro_huesped';
    protected $keyType = 'string';
    public $incrementing = false;

    public const ESTADO_PENDIENTE  = 'PENDIENTE';
    public const ESTADO_POR_VENCER = 'POR_VENCER';
    public const ESTADO_VENCIDO    = 'VENCIDO';
    public const ESTADO_ENVIADO    = 'ENVIADO';
    public const ESTADO_NO_APLICA  = 'NO_APLICA';
    public const ESTADO_ANULADO    = 'ANULADO';

    /** Estados que el job horario puede recalcular; los demás son finales/manuales. */
    public const ESTADOS_AUTOMATICOS = [self::ESTADO_PENDIENTE, self::ESTADO_POR_VENCER, self::ESTADO_VENCIDO];

    protected $fillable = [
        'estancia_id', 'cliente_id',
        'tipo_documento', 'numero_documento', 'digito_verificador', 'fecha_caducidad_doc',
        'nacionalidad_iso3', 'nombres', 'apellido_paterno', 'apellido_materno',
        'sexo', 'fecha_nacimiento', 'telefono', 'email',
        'fecha_ingreso', 'fecha_salida_prevista', 'fecha_salida_real',
        'habitacion', 'tarifa_total', 'moneda',
        'documento_path', 'documento_sha256', 'documento_bytes',
        'estado', 'enviado_at', 'enviado_por', 'constancia_path', 'observaciones',
        'excepcion_supervisor', 'excepcion_usuario_id', 'sla_pausado',
        'created_by',
    ];

    protected $casts = [
        'numero_documento'      => 'encrypted',
        'fecha_caducidad_doc'   => 'date',
        'fecha_nacimiento'      => 'date',
        'fecha_ingreso'         => 'date',
        'fecha_salida_prevista' => 'date',
        'fecha_salida_real'     => 'date',
        'tarifa_total'          => 'decimal:2',
        'enviado_at'            => 'datetime',
        'excepcion_supervisor'  => 'boolean',
        'sla_pausado'           => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (MigRegistroHuesped $r) {
            if (!$r->id) {
                $r->id = (string) Str::uuid();
            }
            if (!$r->estado) {
                $r->estado = self::ESTADO_PENDIENTE;
            }
        });

        // Normalización (§4): mayúsculas, sin espacios sobrantes. El cast
        // 'encrypted' usa un IV aleatorio: dos cifrados del mismo texto
        // producen ciphertexts distintos, así que no sirve para búsqueda ni
        // UNIQUE. Mantenemos un hash determinístico aparte para eso.
        static::saving(function (MigRegistroHuesped $r) {
            if ($r->numero_documento) {
                $r->numero_documento = strtoupper(trim($r->numero_documento));
                $r->numero_documento_hash = static::hashDocumento($r->numero_documento);
            }
        });
    }

    public static function hashDocumento(string $numero): string
    {
        return hash_hmac('sha256', strtoupper(trim($numero)), config('app.key'));
    }

    public function estancia(): BelongsTo
    {
        return $this->belongsTo(Estancia::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(MigTipoDocumento::class, 'tipo_documento', 'codigo');
    }

    public function nacionalidad(): BelongsTo
    {
        return $this->belongsTo(MigNacionalidad::class, 'nacionalidad_iso3', 'iso3');
    }

    public function enviadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'enviado_por');
    }

    public function excepcionUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'excepcion_usuario_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    public function accesos(): HasMany
    {
        return $this->hasMany(MigAccesoLog::class, 'registro_id')->orderByDesc('created_at');
    }

    public function nombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}");
    }

    public function getNombreCompletoAttribute(): string
    {
        return $this->nombreCompletoAttribute();
    }

    /** Horas transcurridas desde el check-in (created_at). */
    public function horasTranscurridas(): float
    {
        return $this->created_at->diffInMinutes(now()) / 60;
    }

    /**
     * Estado que debería tener AHORA MISMO si es uno de los automáticos,
     * sin persistir. Útil para mostrar frescura entre corridas del job horario.
     * Los estados finales/manuales (ENVIADO, NO_APLICA, ANULADO) no cambian.
     */
    public function estadoCalculado(): string
    {
        if (!in_array($this->estado, self::ESTADOS_AUTOMATICOS, true)) {
            return $this->estado;
        }
        if ($this->sla_pausado) {
            return $this->estado;
        }

        $slaHoras = (float) config('migraciones.sla_horas', 24);
        $horas = $this->horasTranscurridas();

        if ($horas >= $slaHoras) {
            return self::ESTADO_VENCIDO;
        }
        if ($horas >= $slaHoras / 2) {
            return self::ESTADO_POR_VENCER;
        }
        return self::ESTADO_PENDIENTE;
    }

    public function horasRestantesSla(): float
    {
        $slaHoras = (float) config('migraciones.sla_horas', 24);
        return max(0, $slaHoras - $this->horasTranscurridas());
    }

    /**
     * Un stub de excepción de supervisor (§5.1) se crea con los campos de
     * identidad en null para no bloquear el check-in. Mientras falten, el
     * registro no puede pasar a ENVIADO ni considerarse listo para el portal.
     */
    public function estaCompleto(): bool
    {
        foreach ([
            'tipo_documento', 'numero_documento', 'fecha_caducidad_doc', 'nacionalidad_iso3',
            'nombres', 'apellido_paterno', 'sexo', 'fecha_nacimiento',
            'fecha_ingreso', 'fecha_salida_prevista', 'habitacion', 'tarifa_total',
        ] as $campo) {
            if (is_null($this->{$campo})) {
                return false;
            }
        }
        return !is_null($this->documento_path);
    }
}
