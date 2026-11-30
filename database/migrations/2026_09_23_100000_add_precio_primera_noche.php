<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Precio escalonado por duracion de estadia.
 *
 * La primera noche puede costar distinto que las siguientes (hoy: S/ 100 la
 * primera y S/ 80 desde la segunda, solo en las matrimoniales). Si la columna
 * es NULL, el tipo no tiene recargo y se cobra precio_noche todas las noches.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->decimal('precio_primera_noche', 10, 2)->nullable()->after('precio_noche');
        });

        // Se guarda tambien en la reserva para que el total quede explicado:
        // sin esto, una reserva de 3 noches diria precio_noche=80 y total=260,
        // que no multiplica, y recepcion no sabria por que.
        Schema::table('reservas', function (Blueprint $table) {
            $table->decimal('precio_primera_noche', 10, 2)->nullable()->after('precio_noche');
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->dropColumn('precio_primera_noche');
        });
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn('precio_primera_noche');
        });
    }
};
