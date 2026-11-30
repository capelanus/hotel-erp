<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reserva_seguimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('canal', 20)->default('otro');
            $table->text('nota');
            $table->timestamps();
            $table->index(['reserva_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_seguimientos');
    }
};
