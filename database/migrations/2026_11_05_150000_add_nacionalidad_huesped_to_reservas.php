<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La nacionalidad se preguntaba recién en el check-in. Cuando el huésped
 * venía con reserva y se le hacía el check-in desde ahí, no había dónde
 * anotarla y el cliente quedaba sin ese dato.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservas', 'nacionalidad_huesped')) {
            Schema::table('reservas', function (Blueprint $table) {
                $table->string('nacionalidad_huesped', 100)->nullable()->after('documento_huesped');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservas', 'nacionalidad_huesped')) {
            Schema::table('reservas', function (Blueprint $table) {
                $table->dropColumn('nacionalidad_huesped');
            });
        }
    }
};
