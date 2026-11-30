<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->decimal('precio_late_checkout', 8, 2)->nullable()->after('precio_hora_noche');
        });

        Schema::table('pagos_estancia', function (Blueprint $table) {
            $table->string('tipo')->nullable()->after('monto');
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->dropColumn('precio_late_checkout');
        });
        Schema::table('pagos_estancia', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
