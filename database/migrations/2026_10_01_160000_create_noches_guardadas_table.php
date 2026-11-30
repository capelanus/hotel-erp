<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Noches que el huésped pagó y no usó (salió antes, compensación, noche que
 * Booking cobró y no se consumió) y que el hotel le guarda para más adelante.
 *
 * Hasta ahora recepción las disfrazaba de reservas con fecha en 2030 para que
 * no se perdieran: sin caducidad, sin saber a quién se le debe qué, y
 * bloqueando disponibilidad de una fecha imposible. Aquí viven con su propio
 * estado y un vencimiento de 45 días como máximo.
 *
 * El dinero NO vuelve a entrar cuando se usan: ya entró a caja el día que se
 * cobró. Al aplicarlas se crea un pago de tipo noche_guardada, que cuenta en
 * la cuenta del huésped pero queda fuera de los reportes de caja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('noches_guardadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->default(1);

            // A quién se le debe
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->string('nombre_huesped', 200);
            $table->string('telefono_huesped', 30)->nullable();
            $table->string('documento_huesped', 30)->nullable();

            // Qué se le guardó
            $table->unsignedTinyInteger('noches')->default(1);
            $table->decimal('monto', 10, 2)->default(0);
            $table->string('motivo', 255);
            /* Cómo pagó el huésped el día que entró la plata. Se conserva para
               que el pago que acredita el canje salga con el mismo método y la
               cuenta del huésped cuadre con lo que firmó. */
            $table->string('metodo_pago_origen', 20)->default('efectivo');

            // De dónde sale
            $table->foreignId('estancia_origen_id')->nullable()->constrained('estancias')->nullOnDelete();
            $table->foreignId('reserva_origen_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->foreignId('creada_por_id')->nullable()->constrained('usuarios')->nullOnDelete();

            // Vigencia y estado
            $table->date('vence_at');
            $table->string('estado', 20)->default('disponible'); // disponible | usada | vencida | anulada

            // Cómo se cerró
            $table->foreignId('usada_en_estancia_id')->nullable()->constrained('estancias')->nullOnDelete();
            $table->foreignId('pago_id')->nullable()->constrained('pagos_estancia')->nullOnDelete();
            $table->foreignId('usada_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('usada_at')->nullable();
            $table->string('cierre_motivo', 255)->nullable();

            $table->timestamps();
            $table->index(['empresa_id', 'estado', 'vence_at']);
            $table->index('documento_huesped');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('noches_guardadas');
    }
};
