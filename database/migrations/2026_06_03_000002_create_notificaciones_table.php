<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->default(1);
            $table->string('tipo', 50); // limpieza_iniciada, limpieza_completada, mantenimiento_iniciado, mantenimiento_completado
            $table->string('mensaje');
            $table->unsignedBigInteger('habitacion_id')->nullable();
            $table->boolean('leida')->default(false);
            $table->timestamps();
            $table->index(['empresa_id', 'leida', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
