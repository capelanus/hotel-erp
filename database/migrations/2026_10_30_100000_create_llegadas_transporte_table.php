<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cómo llegó cada huésped desde el aeropuerto y cuánto pagó.
 *
 * La página /aeropuerto/ del sitio promete que publicaremos rangos reales
 * «con su fecha y su número de casos» en vez de inventar una tabla de
 * tarifas. Esto es de donde van a salir: recepción ya pregunta «¿cómo
 * llegaste?» en el check-in, así que solo hay que anotar la respuesta.
 *
 * Con tres meses de esto el hostal tiene el único dato honesto que hay sobre
 * lo que cuesta de verdad salir de Jorge Chávez. Nadie lo puede copiar porque
 * nadie más lo está midiendo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llegadas_transporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            $table->date('fecha');
            $table->time('hora')->nullable();

            // uber | cabify | indrive | taxi_aeropuerto | taxi_calle |
            // aerodirecto | traslado_nuestro | otro
            $table->string('medio', 24);
            $table->decimal('monto', 8, 2)->nullable();
            $table->char('moneda', 3)->default('PEN');

            $table->string('origen', 40)->default('aeropuerto');
            $table->string('destino', 40)->default('hostal');

            $table->foreignId('estancia_id')->nullable()->constrained('estancias')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['empresa_id', 'fecha']);
            $table->index(['empresa_id', 'medio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llegadas_transporte');
    }
};
