<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonos_reserva', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->decimal('monto', 10, 2);
            $table->enum('metodo_pago', ['efectivo', 'yape_plin', 'pos', 'transferencia']);
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->index('reserva_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonos_reserva');
    }
};
