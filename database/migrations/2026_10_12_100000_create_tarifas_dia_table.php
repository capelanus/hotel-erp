<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Precio de una noche concreta para un tipo de habitación (temporada alta o
 * baja), editable desde el calendario como en el extranet de Booking.
 *
 * Solo se guardan las excepciones: si un día no tiene fila, vale la tarifa
 * base de siempre (habitaciones.precio_noche y el recargo de primera noche).
 * Volver un día a la tarifa base es borrar su fila.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifas_dia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->default(1);
            $table->string('tipo', 30);
            $table->date('fecha');
            $table->decimal('precio', 10, 2);
            $table->foreignId('actualizado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empresa_id', 'tipo', 'fecha']);
            $table->index(['empresa_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas_dia');
    }
};
