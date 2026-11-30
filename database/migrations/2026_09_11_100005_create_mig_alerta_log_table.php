<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dedup de la alerta diaria de vencidos (§8): una fila por día en que se
     * disparó la alerta, para no enviar más de una notificación diaria.
     */
    public function up(): void
    {
        Schema::create('mig_alerta_log', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->integer('vencidos_count');
            $table->timestamp('enviado_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mig_alerta_log');
    }
};
