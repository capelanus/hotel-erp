<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mig_acceso_log', function (Blueprint $table) {
            $table->id();
            $table->uuid('registro_id');
            $table->foreign('registro_id')->references('id')->on('mig_registro_huesped')->onDelete('cascade');
            $table->foreignId('usuario_id')->constrained('usuarios')->onDelete('cascade');
            $table->string('accion', 24); // VER | VER_DOCUMENTO | EDITAR | DESCARGAR | ENVIAR | ANULAR
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('registro_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mig_acceso_log');
    }
};
