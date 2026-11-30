<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('habitacion_id')->nullable()->after('cliente_id')->constrained('habitaciones')->onDelete('set null');
            $table->string('metodo_pago')->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['habitacion_id']);
            $table->dropColumn(['habitacion_id', 'metodo_pago']);
        });
    }
};
