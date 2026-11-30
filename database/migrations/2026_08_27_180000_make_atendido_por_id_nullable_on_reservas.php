<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las reservas que entran por el motor web publico no tienen recepcionista
 * asignado en el momento de crearse: las atiende quien confirma despues.
 * Sin esto, toda reserva desde la web fallaba con SQLSTATE 1364.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table("reservas", function (Blueprint $table) {
            $table->unsignedBigInteger("atendido_por_id")->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table("reservas", function (Blueprint $table) {
            $table->unsignedBigInteger("atendido_por_id")->nullable(false)->change();
        });
    }
};
