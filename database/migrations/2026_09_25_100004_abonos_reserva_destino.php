<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cada abono termina en un destino: estancia (se aplicó al check-in),
 * no_show, cancelacion_con_cargo o devuelto. Mientras la reserva está
 * viva, destino es NULL.
 *
 * pagos_estancia admite ahora 'transferencia' para poder copiar los abonos
 * como pagos previos de la estancia sin perder el medio real.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abonos_reserva', function (Blueprint $table) {
            $table->string('destino', 30)->nullable()->after('notas');
            $table->dateTime('destino_at')->nullable()->after('destino');
            $table->foreignId('pago_id')->nullable()->after('destino_at')
                ->constrained('pagos_estancia')->nullOnDelete();
        });

        DB::statement("ALTER TABLE pagos_estancia MODIFY COLUMN metodo_pago ENUM('efectivo','yape_plin','pos','transferencia') NOT NULL");

        // Histórico: lo ya convertido quedó aplicado a su estancia (sin mover
        // pagos, porque monto_cancelado ya lo incluía); lo cancelado con cargo
        // quedó retenido.
        DB::statement("
            UPDATE abonos_reserva a JOIN reservas r ON r.id = a.reserva_id
               SET a.destino = 'estancia', a.destino_at = r.updated_at
             WHERE r.estado = 'llego' AND a.destino IS NULL
        ");
        DB::statement("
            UPDATE abonos_reserva a JOIN reservas r ON r.id = a.reserva_id
               SET a.destino = 'cancelacion_con_cargo', a.destino_at = r.updated_at
             WHERE r.estado = 'cancelada_con_cargo' AND a.destino IS NULL
        ");
    }

    public function down(): void
    {
        DB::statement("UPDATE pagos_estancia SET metodo_pago = 'yape_plin' WHERE metodo_pago = 'transferencia'");
        DB::statement("ALTER TABLE pagos_estancia MODIFY COLUMN metodo_pago ENUM('efectivo','yape_plin','pos') NOT NULL");

        Schema::table('abonos_reserva', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pago_id');
            $table->dropColumn(['destino', 'destino_at']);
        });
    }
};
