<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cola de mensajes de WhatsApp (Cloud API de Meta). Igual que
 * webhook_entregas: el ERP encola, se intenta enviar al momento y el
 * scheduler reintenta lo que falló. Así un corte de Meta no traba el
 * check-out ni se pierde el aviso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_mensajes', function (Blueprint $table) {
            $table->id();
            $table->string('evento', 40);                 // limpieza_pendiente, prueba…
            $table->string('destino', 20);                // solo dígitos: 51987654321
            $table->string('plantilla', 100);
            $table->string('idioma', 10);
            $table->json('parametros')->nullable();
            $table->foreignId('habitacion_id')->nullable()->constrained('habitaciones')->nullOnDelete();
            $table->foreignId('estancia_id')->nullable()->constrained('estancias')->nullOnDelete();
            $table->string('estado', 15)->default('pendiente');   // pendiente | enviado | fallido
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestamp('proximo_intento_at')->nullable()->index();
            $table->string('wamid', 120)->nullable();     // id del mensaje en WhatsApp
            $table->text('ultimo_error')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_mensajes');
    }
};
