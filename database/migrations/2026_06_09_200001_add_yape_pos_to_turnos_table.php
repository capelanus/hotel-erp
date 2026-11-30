<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->decimal('yape_turno', 10, 2)->default(0)->after('efectivo_caja_tienda');
            $table->decimal('pos_turno', 10, 2)->default(0)->after('yape_turno');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['yape_turno', 'pos_turno']);
        });
    }
};
