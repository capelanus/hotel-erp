<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Turno extends Model
{
    protected $fillable = [
        'usuario_id',
        'inicio_turno',
        'fin_turno',
        'efectivo_anterior',
        'efectivo_caja_tienda',
        'yape_turno',
        'pos_turno',
        'notas',
        'estado',
        'cerrado_manual',
        'turno_tipo', 'hora_programada', 'minutos_tarde', 'calificacion', 'calificacion_detalle',
        'efectivo_esperado_cierre',
        'yape_esperado_cierre',
        'pos_esperado_cierre',
        'motivo_diferencia',
        'cierre_checks',
    ];

    protected $casts = [
        'cerrado_manual' => 'boolean',
        'cierre_checks'  => 'array',
        'hora_programada'      => 'datetime',
        'calificacion_detalle' => 'array',
    ];

    /**
     * Comprobaciones que el recepcionista marca a mano antes de cerrar.
     * La clave es el nombre del campo del formulario.
     */
    public const CHECKS = [
        'check_conteo'       => 'Conté el efectivo billete por billete y lo dejo en la caja',
        'check_gastos'       => 'Registré todos los gastos y las entregas de efectivo del turno',
        'check_habitaciones' => 'Las habitaciones ocupadas en el sistema son las ocupadas de verdad',
        'check_pendientes'   => 'Revisé lo que dejo pendiente al siguiente turno',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /** Contado − esperado al cerrar. Null si no se guardó lo esperado (cierres antiguos o automáticos). */
    public function diferenciaCierre(): ?float
    {
        if ($this->efectivo_esperado_cierre === null) {
            return null;
        }

        return round((float) $this->efectivo_anterior - (float) $this->efectivo_esperado_cierre, 2);
    }

    /**
     * El turno de recepción que el sistema le cerró a este usuario (corte de
     * las 07:00 o entrada del siguiente recepcionista) y todavía no contó:
     * su último turno, de hoy, sin otro abierto. Mientras exista, «Mi turno»
     * le deja mandar el conteo y cerrarlo como corresponde.
     */
    public static function pendienteDeConteo(Usuario $u): ?self
    {
        if (! in_array($u->rol, ['recepcionista', 'empleado'], true)) {
            return null;
        }
        $ultimo = self::where('usuario_id', $u->id)->latest('inicio_turno')->first();
        if (! $ultimo || ! $ultimo->cerradoSinConteo() || ! $ultimo->fin_turno) {
            return null;
        }

        return \Carbon\Carbon::parse($ultimo->fin_turno)->gte(\App\Console\Commands\CortarTurnosDia::inicioDiaHotelero()) ? $ultimo : null;
    }

    /** Cerrado por el sistema (siguiente turno, nuevo login) sin que nadie contara la caja. */
    public function cerradoSinConteo(): bool
    {
        return $this->estado === 'cerrado' && $this->cerrado_manual === false;
    }
}
