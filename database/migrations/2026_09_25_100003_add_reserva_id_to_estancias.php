<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vínculo estancia → reserva (hasta ahora solo existía reservas.estancia_id).
 * Se rellena con las conversiones ya hechas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->foreignId('reserva_id')->nullable()->after('habitacion_id')
                ->constrained('reservas')->nullOnDelete();
        });

        DB::statement("
            UPDATE estancias e
              JOIN reservas r ON r.estancia_id = e.id
               SET e.reserva_id = r.id
             WHERE e.reserva_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reserva_id');
        });
    }
};
