<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horario_semana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->onDelete('cascade');
            $table->date('semana_inicio');               // siempre lunes
            $table->tinyInteger('dia');                  // 0=lun … 6=dom
            $table->string('turno');                     // manana|tarde|noche|dia|limpieza
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->onDelete('set null');
            $table->timestamps();
            $table->unique(['empresa_id', 'semana_inicio', 'dia', 'turno'], 'horario_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horario_semana');
    }
};
