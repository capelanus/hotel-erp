<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_limpieza', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->onDelete('cascade');
            $table->foreignId('habitacion_id')->constrained('habitaciones')->onDelete('cascade');
            $table->foreignId('iniciado_por_id')->nullable()->constrained('usuarios')->onDelete('set null');
            $table->foreignId('limpiado_por_id')->nullable()->constrained('usuarios')->onDelete('set null');
            $table->text('observaciones')->nullable();
            $table->json('fotos')->nullable();
            $table->enum('estado', ['pendiente', 'completado'])->default('pendiente');
            $table->timestamp('completado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_limpieza');
    }
};
