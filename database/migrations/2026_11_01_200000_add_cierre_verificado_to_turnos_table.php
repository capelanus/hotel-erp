<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cierre de turno verificado a mano. Hasta ahora el formulario traía el
 * efectivo contado en 0 por defecto y nunca pedía Yape ni POS: 95 de los
 * 153 turnos cerrados desde octubre quedaron con S/ 0 "contado", y el
 * cuadre marcaba "Falta" en casi todos.
 *
 * Se guarda lo que el sistema esperaba en el momento del cierre (para que
 * el reporte no cambie si después se corrige un pago), el motivo de la
 * diferencia si la hubo, y qué comprobaciones marcó el recepcionista.
 * cerrado_manual queda en null para los turnos anteriores (no se sabe),
 * true si se cerró con el formulario y false si lo cerró el sistema solo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->boolean('cerrado_manual')->nullable()->after('estado');
            $table->decimal('efectivo_esperado_cierre', 10, 2)->nullable()->after('cerrado_manual');
            $table->decimal('yape_esperado_cierre', 10, 2)->nullable()->after('efectivo_esperado_cierre');
            $table->decimal('pos_esperado_cierre', 10, 2)->nullable()->after('yape_esperado_cierre');
            $table->text('motivo_diferencia')->nullable()->after('pos_esperado_cierre');
            $table->json('cierre_checks')->nullable()->after('motivo_diferencia');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn([
                'cerrado_manual', 'efectivo_esperado_cierre', 'yape_esperado_cierre',
                'pos_esperado_cierre', 'motivo_diferencia', 'cierre_checks',
            ]);
        });
    }
};
