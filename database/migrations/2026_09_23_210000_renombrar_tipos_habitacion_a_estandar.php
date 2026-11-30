<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Consolida la denominación de habitaciones: 'matrimonial_estandar',
 * 'matrimonial_superior' y 'queen' pasan a un único tipo 'estandar'.
 * Las dobles ('doble_2_1', 'doble_2_2') no cambian de nombre ni de precio.
 *
 * Precios de 'estandar': matrimonial_estandar y matrimonial_superior ya
 * estaban en 80 (100 la primera noche), así que quedan igual. La única
 * habitación 'queen' (precio plano 100, sin recargo) se actualiza a ese
 * mismo esquema 80/100 para quedar consistente con el resto del tipo.
 *
 * También migra reservas.tipo_habitacion (histórico incluido, para que
 * ningún registro quede referenciando una denominación que ya no existe)
 * y limpia los overrides de visibilidad de la torre de control WEB que
 * apuntaban a los tipos que desaparecen.
 */
return new class extends Migration
{
    private const TIPOS_A_CONSOLIDAR = ['matrimonial_estandar', 'matrimonial_superior', 'queen'];

    public function up(): void
    {
        DB::table('habitaciones')
            ->whereIn('tipo', ['matrimonial_estandar', 'matrimonial_superior'])
            ->update(['tipo' => 'estandar']);

        DB::table('habitaciones')
            ->where('tipo', 'queen')
            ->update(['tipo' => 'estandar', 'precio_noche' => 80, 'precio_primera_noche' => 100]);

        DB::table('reservas')
            ->whereIn('tipo_habitacion', array_merge(self::TIPOS_A_CONSOLIDAR, ['king']))
            ->update(['tipo_habitacion' => 'estandar']);

        DB::table('web_tipo_overrides')
            ->whereIn('tipo', array_merge(self::TIPOS_A_CONSOLIDAR, ['king']))
            ->delete();
    }

    public function down(): void
    {
        // Irreversible de forma exacta: no se puede reconstruir cuál
        // habitación 'estandar' era antes matrimonial_estandar, superior
        // o queen (ni cuál 'queen' tenía precio plano 100). No hace falta
        // para el flujo normal de despliegue; si se necesita revertir,
        // se hace a mano contra un respaldo.
    }
};
