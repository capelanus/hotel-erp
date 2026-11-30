<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Máquina de estados de reservas.
 *
 * El enum MySQL de 4 valores pasa a VARCHAR(30) para no tener que alterar
 * la tabla en cada estado nuevo; el catálogo vive en App\Enums\EstadoReserva.
 *
 * Mapeo de datos (up):   pendiente→solicitada · convertida→llego ·
 *   cancelada→cancelada_con_cargo si tenía abono, si no cancelada_sin_cargo.
 * Mapeo inverso (down):  solicitada→pendiente · recordada→confirmada ·
 *   llego→convertida · no_show y cancelada_*→cancelada (con pérdida de matiz).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE reservas MODIFY COLUMN estado VARCHAR(30) NOT NULL DEFAULT 'solicitada'");

        DB::statement("UPDATE reservas SET estado = 'solicitada' WHERE estado = 'pendiente'");
        DB::statement("UPDATE reservas SET estado = 'llego'      WHERE estado = 'convertida'");
        DB::statement("
            UPDATE reservas r
               SET estado = CASE
                   WHEN r.adelanto > 0
                     OR EXISTS (SELECT 1 FROM abonos_reserva a WHERE a.reserva_id = r.id AND a.monto > 0)
                   THEN 'cancelada_con_cargo'
                   ELSE 'cancelada_sin_cargo'
               END
             WHERE r.estado = 'cancelada'
        ");

        Schema::table('reservas', function (Blueprint $table) {
            $table->dateTime('fecha_limite_adelanto')->nullable()->after('estado');
            $table->dateTime('proximo_seguimiento_at')->nullable()->after('fecha_limite_adelanto');
            $table->dateTime('recordada_at')->nullable()->after('proximo_seguimiento_at');
            $table->dateTime('no_show_at')->nullable()->after('recordada_at');
            $table->dateTime('cancelada_at')->nullable()->after('no_show_at');
            $table->string('motivo_cancelacion', 255)->nullable()->after('cancelada_at');
            $table->index('proximo_seguimiento_at');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropIndex(['proximo_seguimiento_at']);
            $table->dropColumn([
                'fecha_limite_adelanto', 'proximo_seguimiento_at', 'recordada_at',
                'no_show_at', 'cancelada_at', 'motivo_cancelacion',
            ]);
        });

        DB::statement("UPDATE reservas SET estado = 'pendiente'  WHERE estado = 'solicitada'");
        DB::statement("UPDATE reservas SET estado = 'confirmada' WHERE estado = 'recordada'");
        DB::statement("UPDATE reservas SET estado = 'convertida' WHERE estado = 'llego'");
        DB::statement("UPDATE reservas SET estado = 'cancelada'  WHERE estado IN ('no_show','cancelada_con_cargo','cancelada_sin_cargo')");

        DB::statement("ALTER TABLE reservas MODIFY COLUMN estado ENUM('pendiente','confirmada','cancelada','convertida') NOT NULL DEFAULT 'pendiente'");
    }
};
