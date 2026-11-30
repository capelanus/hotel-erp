<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Yape y POS declarados al cerrar pasan a ser opcionales (pedido del dueño,
 * 02/11): con NULL se distingue "no lo declaró" de "declaró S/ 0".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->decimal('yape_turno', 10, 2)->nullable()->default(null)->change();
            $table->decimal('pos_turno', 10, 2)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->decimal('yape_turno', 10, 2)->nullable(false)->default(0)->change();
            $table->decimal('pos_turno', 10, 2)->nullable(false)->default(0)->change();
        });
    }
};
