<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipo de evento. La sala nació pensada para talleres (por eso la columna
 * `facilitador`), pero también se alquila para cumpleaños, baby showers y
 * reuniones: quien reserva no siempre es un facilitador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casa_llama_reservas', function (Blueprint $table) {
            // taller | celebracion | reunion | clase | otro
            $table->string('tipo_evento', 20)->default('taller')->after('titulo');
        });
    }

    public function down(): void
    {
        Schema::table('casa_llama_reservas', function (Blueprint $table) {
            $table->dropColumn('tipo_evento');
        });
    }
};
