<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->default(1);
            $table->unsignedBigInteger('habitacion_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('atendido_por_id');
            $table->string('nombre_huesped');
            $table->string('telefono_huesped')->nullable();
            $table->string('email_huesped')->nullable();
            $table->unsignedTinyInteger('num_pax')->default(1);
            $table->date('fecha_reserva');
            $table->time('hora_reserva');
            $table->date('fecha_llegada');
            $table->time('hora_llegada')->default('13:00:00');
            $table->unsignedTinyInteger('noches')->default(1);
            $table->decimal('precio_noche', 10, 2);
            $table->decimal('total', 10, 2);
            $table->decimal('adelanto', 10, 2)->default(0);
            $table->string('metodo_adelanto')->nullable();
            $table->decimal('early_checkin_cobro', 10, 2)->nullable();
            $table->text('notas_huesped')->nullable();
            $table->enum('estado', ['pendiente', 'confirmada', 'cancelada', 'convertida'])->default('pendiente');
            $table->unsignedBigInteger('estancia_id')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'estado', 'fecha_llegada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
