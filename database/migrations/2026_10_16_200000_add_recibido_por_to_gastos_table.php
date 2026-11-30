<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Efectivo que recepción entrega a administración. Se guarda en gastos con
 * categoría "entrega_efectivo" (sale del cajón) pero no es un gasto: no
 * resta del ingreso neto. recibido_por_id dice quién se llevó la plata.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->foreignId('recibido_por_id')->nullable()->after('usuario_id')
                ->constrained('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recibido_por_id');
        });
    }
};
