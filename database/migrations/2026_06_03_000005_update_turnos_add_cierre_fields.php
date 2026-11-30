<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->decimal('efectivo_anterior', 10, 2)->default(0)->after('fin_turno');
            $table->decimal('efectivo_caja_tienda', 10, 2)->default(0)->after('efectivo_anterior');
            $table->text('notas')->nullable()->after('efectivo_caja_tienda');
            $table->enum('estado', ['abierto', 'cerrado'])->default('abierto')->after('notas');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['efectivo_anterior', 'efectivo_caja_tienda', 'notas', 'estado']);
        });
    }
};
