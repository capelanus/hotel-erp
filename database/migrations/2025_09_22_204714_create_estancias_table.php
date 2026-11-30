<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estancias', function (Blueprint $table) {
            $table->id();

            $table->foreignId('empresa_id')->constrained('empresas')->onDelete('cascade');
            $table->foreignId('cliente_id')->constrained('clientes')->onDelete('cascade');
            $table->foreignId('habitacion_id')->constrained('habitaciones')->onDelete('cascade');

            // recepcionista que hace el checkin
            $table->foreignId('recepcionista_id')->nullable()->constrained('usuarios')->onDelete('set null');

            // recepcionista que hace el checkout (nuevo campo)
            $table->foreignId('recepcionista_checkout_id')->nullable()->constrained('usuarios')->onDelete('set null');

            $table->date('checkin_fecha');
            $table->time('checkin_hora')->default('12:00:00');
            $table->date('checkout_fecha');
            $table->time('checkout_hora')->default('12:00:00');

            $table->string('estado')->default('pendiente');
            $table->integer('num_huespedes')->nullable();
            $table->integer('noches')->nullable();
            $table->string('metodo_pago')->nullable();
            $table->decimal('monto_cancelado', 10, 2)->nullable();
            $table->string('tipo_deuda')->nullable();
            $table->decimal('monto_deuda', 10, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estancias');
    }
};
