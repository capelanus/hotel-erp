<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gastos_hotel', function (Blueprint $table) {
            // Añadir índice simple antes de borrar el compuesto (requerido por el FK)
            $table->index('empresa_id', 'gastos_hotel_empresa_id_index');
        });
        Schema::table('gastos_hotel', function (Blueprint $table) {
            $table->dropIndex('gastos_hotel_empresa_id_mes_index');
            $table->dropColumn('mes');
        });
    }

    public function down(): void
    {
        Schema::table('gastos_hotel', function (Blueprint $table) {
            $table->string('mes', 7)->nullable()->after('monto');
            $table->index(['empresa_id', 'mes']);
        });
    }
};
