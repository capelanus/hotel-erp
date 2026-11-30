<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reparaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->default(1);
            $table->foreignId('habitacion_id')->nullable()->constrained('habitaciones')->nullOnDelete();
            $table->text('descripcion');
            $table->enum('prioridad', ['baja', 'media', 'alta'])->default('media');
            $table->enum('estado', ['pendiente', 'resuelta'])->default('pendiente');
            $table->foreignId('reportado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('resuelto_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->text('notas_resolucion')->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index('estado');
            $table->index('habitacion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reparaciones');
    }
};
