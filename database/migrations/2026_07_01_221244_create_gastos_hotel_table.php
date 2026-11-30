<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gastos_hotel', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('nombre');
            $table->string('categoria'); // alquiler, luz, agua, telefono, suscripcion, personal, mantenimiento, otro
            $table->decimal('monto', 10, 2);
            $table->string('mes', 7);    // 'YYYY-MM'
            $table->string('metodo_pago')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->foreign('empresa_id')->references('id')->on('empresas');
            $table->index(['empresa_id', 'mes']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gastos_hotel');
    }
};
