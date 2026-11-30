<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agenda de Sala de Eventos, el salón de eventos.
 *
 * Hasta ahora las reservas de la sala no se registraban en ninguna parte: se
 * acordaban por WhatsApp. Eso impedía dos cosas que el negocio necesita:
 *   1. saber si la sala está libre antes de prometer una fecha, y
 *   2. medir cuántas horas quedan ociosas, que es de lo que depende que
 *      regalar horas a los facilitadores salga a cuenta o no.
 *
 * La sala es UNA sola, así que la invariante central es que dos reservas
 * confirmadas no se solapen. Eso se comprueba en CasaLlamaAgenda, no aquí:
 * MySQL no tiene restricciones de exclusión por rango.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casa_llama_reservas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin');

            $table->string('titulo', 160);
            $table->string('facilitador', 160);
            $table->string('telefono', 32)->nullable();
            $table->string('email', 160)->nullable();
            // Si el facilitador ya es cliente del hostal, se enlaza; si no, va suelto.
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->unsignedSmallInteger('personas')->nullable();

            // hora | medio_dia | dia_completo | bono | huesped | cortesia
            $table->string('modalidad', 20)->default('hora');

            $table->decimal('horas', 4, 1);
            // Lo que se cobra y lo que se regala, por separado: sin esta
            // separación no se puede medir cuánto cuesta el beneficio.
            $table->decimal('horas_cobradas', 4, 1)->default(0);
            $table->decimal('horas_bonificadas', 4, 1)->default(0);
            // Habitaciones que ocupan sus alumnos esa noche, verificadas por
            // recepción. De aquí salen las horas bonificadas.
            $table->unsignedSmallInteger('habitaciones_acreditadas')->default(0);

            $table->decimal('precio_hora', 8, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->decimal('adelanto', 10, 2)->default(0);
            $table->string('metodo_pago', 30)->nullable();

            // solicitada | confirmada | realizada | cancelada
            $table->string('estado', 20)->default('solicitada');
            $table->text('notas')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['empresa_id', 'fecha']);
            $table->index(['empresa_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casa_llama_reservas');
    }
};
