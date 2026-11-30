<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Historial extends Model
{
    protected $table = 'historial';

    protected $fillable = ['empresa_id', 'usuario_id', 'accion', 'detalle', 'entidad', 'entidad_id'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public static function log(string $accion, ?string $detalle = null, ?string $entidad = null, ?int $entidad_id = null): static
    {
        return static::create([
            'empresa_id' => Auth::user()?->empresa_id ?? 1,
            'usuario_id' => Auth::id(),
            'accion'     => $accion,
            'detalle'    => $detalle,
            'entidad'    => $entidad,
            'entidad_id' => $entidad_id,
        ]);
    }

    // Etiquetas legibles para cada acción
    public static array $etiquetas = [
        'check_in'             => 'Check-in',
        'check_out'            => 'Check-out',
        'checkin_editado'      => 'Check-in editado',
        'renovacion'           => 'Renovación',
        'efectivo_entregado'   => 'Efectivo entregado a administración',
        'pago_corregido'       => 'Pago corregido',
        'turno_cerrado'        => 'Cierre de turno (caja contada)',
        'turno_cortado'        => 'Turno cortado a las 07:00 (sin cierre manual)',
        'efectivo_entregado_eliminado' => 'Entrega de efectivo eliminada',
        // Se intentó renovar pero no se añadieron días ni horas, así que la
        // salida no se movió: queda registrado el intento, sin contar como
        // una renovación real en los contadores del día.
        'renovacion_sin_cambio'=> 'Renovación sin cambio',
        'renovacion_editada'   => 'Renovación editada',
        'renovacion_eliminada' => 'Renovación eliminada',
        'cambio_hab'           => 'Cambio de habitación',
        'pago_agregado'        => 'Pago agregado',
        'pago_eliminado'       => 'Pago eliminado',
        'venta'                => 'Venta tienda',
        'gasto'                => 'Gasto registrado',
        'gasto_eliminado'      => 'Gasto eliminado',
        'reserva_creada'       => 'Reserva creada',
        'reserva_editada'      => 'Reserva editada',
        'reserva_confirmada'   => 'Reserva confirmada',
        'reserva_recordada'    => 'Huésped contactado',
        'reserva_reprogramada' => 'Reserva reprogramada',
        'reserva_no_show'      => 'No-show',
        'reserva_cancelada'    => 'Reserva cancelada',
        'reserva_devolucion'   => 'Devolución de adelanto',
        'reserva_checkin'      => 'Check-in desde reserva',
        'reserva_checkin_ignorado' => 'Check-in sin vincular a reserva',
        'reserva_seguimiento'  => 'Seguimiento de reserva',
        'abono_reserva'        => 'Abono de reserva',
        'cliente_creado'       => 'Cliente creado',
        'cliente_editado'      => 'Cliente editado',
        'cliente_eliminado'    => 'Cliente eliminado',
        'reparacion'           => 'Reparación reportada',
        'reparacion_resuelta'  => 'Reparación resuelta',
        'casallama_creada'       => 'Sala de Eventos: reserva creada',
        'casallama_actualizada'  => 'Sala de Eventos: reserva actualizada',
        'casallama_cancelada'    => 'Sala de Eventos: reserva cancelada',
        'casallama_pago'         => 'Sala de Eventos: cobro',
        'casallama_pago_anulado' => 'Sala de Eventos: cobro anulado',
        'limpieza_iniciada'    => 'Limpieza iniciada',
        'mantenimiento_solicitado' => 'Mantenimiento solicitado',
        'habitacion_limpia'    => 'Habitación lista',
        'usuario_creado'       => 'Usuario creado',
        'usuario_editado'      => 'Usuario editado',
        'usuario_eliminado'    => 'Usuario eliminado',
        'habitacion_creada'    => 'Habitación creada',
        'habitacion_editada'   => 'Habitación editada',
        'habitacion_eliminada' => 'Habitación eliminada',
        'ajustes_editados'     => 'Ajustes del hotel',
        'reserva_sobreventa'   => 'Reserva sin cupo (autorizada)',
    ];

    public static array $iconos = [
        'check_in'             => '🏨',
        'check_out'            => '🚪',
        'checkin_editado'      => '✏️',
        'renovacion'           => '🔄',
        'renovacion_sin_cambio'=> '⚪',
        'renovacion_editada'   => '✏️',
        'renovacion_eliminada' => '🗑️',
        'cambio_hab'           => '🔀',
        'pago_agregado'        => '💰',
        'pago_eliminado'       => '🗑️',
        'venta'                => '🛍️',
        'gasto'                => '💸',
        'gasto_eliminado'      => '🗑️',
        'reserva_creada'       => '📋',
        'reserva_editada'      => '✏️',
        'reserva_confirmada'   => '💰',
        'reserva_recordada'    => '📞',
        'reserva_reprogramada' => '📅',
        'reserva_no_show'      => '🚫',
        'reserva_cancelada'    => '❌',
        'reserva_devolucion'   => '↩️',
        'reserva_checkin'      => '✅',
        'reserva_checkin_ignorado' => '⚠️',
        'reserva_seguimiento'  => '📝',
        'abono_reserva'        => '💵',
        'cliente_creado'       => '👤',
        'cliente_editado'      => '✏️',
        'cliente_eliminado'    => '🗑️',
        'reparacion'           => '🔧',
        'reparacion_resuelta'  => '✅',
        'casallama_creada'       => '🏠',
        'casallama_actualizada'  => '🏠',
        'casallama_cancelada'    => '🏠',
        'casallama_pago'         => '💵',
        'casallama_pago_anulado' => '↩️',
        'limpieza_iniciada'    => '🧹',
        'mantenimiento_solicitado' => '🔧',
        'habitacion_limpia'    => '✨',
        'usuario_creado'       => '👥',
        'usuario_editado'      => '✏️',
        'usuario_eliminado'    => '🗑️',
        'habitacion_creada'    => '🏠',
        'habitacion_editada'   => '✏️',
        'habitacion_eliminada' => '🗑️',
    ];

    public static array $colores = [
        'check_in'             => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'check_out'            => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'checkin_editado'      => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'renovacion'           => ['bg'=>'#d4e6f7','color'=>'#1a3d6e','border'=>'#a8cff0'],
        'renovacion_sin_cambio'=> ['bg'=>'#EDE3D4','color'=>'#9B8C7A','border'=>'#DDD0C0'],
        'renovacion_editada'   => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'renovacion_eliminada' => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'cambio_hab'           => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'pago_agregado'        => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'pago_eliminado'       => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'venta'                => ['bg'=>'#ede9fe','color'=>'#5b21b6','border'=>'#c4b5fd'],
        'gasto'                => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'gasto_eliminado'      => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0'],
        'reserva_creada'       => ['bg'=>'#d4e6f7','color'=>'#1a3d6e','border'=>'#a8cff0'],
        'reserva_editada'      => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'reserva_confirmada'   => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'reserva_recordada'    => ['bg'=>'#e3f0fb','color'=>'#1a3d6e','border'=>'#93B4D4'],
        'reserva_reprogramada' => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'reserva_no_show'      => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0'],
        'reserva_cancelada'    => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'reserva_devolucion'   => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'reserva_checkin'      => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'reserva_checkin_ignorado' => ['bg'=>'#ffeee8','color'=>'#7a2600','border'=>'#f0a68a'],
        'reserva_seguimiento'  => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0'],
        'abono_reserva'        => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'cliente_creado'       => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'cliente_editado'      => ['bg'=>'#fef4cc','color'=>'#7a5800','border'=>'#E8D5A0'],
        'cliente_eliminado'    => ['bg'=>'#fce4ec','color'=>'#8c2240','border'=>'#f0b3c7'],
        'reparacion'           => ['bg'=>'#ffeee8','color'=>'#7a2600','border'=>'#f0a68a'],
        'reparacion_resuelta'  => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
        'limpieza_iniciada'    => ['bg'=>'#EDE3D4','color'=>'#4A3728','border'=>'#DDD0C0'],
        'mantenimiento_solicitado' => ['bg'=>'#ffeee8','color'=>'#7a2600','border'=>'#f0a68a'],
        'habitacion_limpia'    => ['bg'=>'#d6f0e2','color'=>'#1e5c38','border'=>'#b0ddc4'],
    ];
}
