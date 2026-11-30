<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cola de envíos de webhook. No usamos colas de Laravel porque este servidor
 * corre con QUEUE_CONNECTION=sync y no hay worker: la tabla hace de cola y
 * el scheduler (cada minuto) la vacía con reintentos y espera creciente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_entregas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('evento', 60)->index();
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->json('payload');
            $table->string('estado', 20)->default('pendiente');   // pendiente | enviado | fallido
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->unsignedSmallInteger('respuesta_http')->nullable();
            $table->text('ultimo_error')->nullable();
            $table->dateTime('proximo_intento_at')->nullable();
            $table->dateTime('enviado_at')->nullable();
            $table->timestamps();
            $table->index(['estado', 'proximo_intento_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_entregas');
    }
};
