<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Solicitudes de cotizacion de grupo que llegan del calculador de /grupos/. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads_grupo', function (Blueprint $table) {
            $table->id();
            $table->string('cotizacion_id', 20)->index();   // el mismo que viaja en el WhatsApp
            $table->string('nombre', 150);
            $table->string('organizacion', 150)->nullable();
            $table->string('email', 150);
            $table->string('whatsapp', 30)->nullable();
            $table->string('tipo_grupo', 60)->nullable();
            $table->text('comentarios')->nullable();
            $table->json('resumen')->nullable();            // el calculo tal cual lo vio el organizador
            $table->boolean('consentimiento')->default(false);
            $table->string('ip', 45)->nullable();
            $table->dateTime('atendido_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads_grupo');
    }
};
