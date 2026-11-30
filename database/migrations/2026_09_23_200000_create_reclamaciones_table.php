<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Libro de Reclamaciones virtual — D.S. 011-2011-PCM y sus modificatorias,
 * Ley 29571 arts. 150 y 151 (mod. Ley 32495).
 *
 * Los datos del proveedor se guardan COPIADOS en cada hoja, no por referencia:
 * el art. 5 exige que la hoja los lleve impresos, y la hoja se conserva 2 años
 * (art. 8), así que debe seguir siendo fiel a lo entregado al consumidor aunque
 * la empresa cambie de razón social.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamaciones', function (Blueprint $table) {
            $table->id();

            // — identificación de la hoja (art. 5, art. 4-A, art. 4-B) —
            $table->string('correlativo', 20)->unique();
            $table->string('codigo_identificacion', 20)->default('LL-VIRTUAL-01');
            $table->char('token', 64)->unique();
            $table->dateTime('presentado_en');                 // la pone el servidor, inmutable
            $table->enum('origen', ['virtual', 'respaldo'])->default('virtual');
            $table->string('numero_hoja_fisica', 20)->nullable();

            // — proveedor, copiado (art. 5) —
            $table->string('proveedor_razon_social', 150);
            $table->char('proveedor_ruc', 11);
            $table->string('proveedor_direccion', 200);

            // — consumidor (art. 5) —
            $table->string('consumidor_nombre', 150);
            $table->enum('consumidor_doc_tipo', ['DNI', 'CE', 'Pasaporte', 'Otro']);
            $table->string('consumidor_doc_numero', 30);
            $table->string('consumidor_domicilio', 200)->nullable();
            $table->string('consumidor_email', 150);
            $table->string('consumidor_telefono', 30)->nullable();
            $table->enum('consumidor_medio_respuesta', ['email', 'domicilio', 'ambos'])->default('email');

            // — menor de edad (art. 5) —
            $table->boolean('menor_de_edad')->default(false);
            $table->string('apoderado_nombre', 150)->nullable();
            $table->string('apoderado_domicilio', 200)->nullable();
            $table->string('apoderado_telefono', 30)->nullable();
            $table->string('apoderado_email', 150)->nullable();

            // — bien o servicio (art. 5) —
            $table->enum('bien_tipo', ['producto', 'servicio'])->default('servicio');
            $table->string('bien_descripcion', 255)->nullable();
            $table->decimal('bien_monto', 10, 2)->nullable();
            $table->string('reserva_codigo', 30)->nullable();

            // — el reclamo (art. 5) —
            $table->enum('tipo', ['reclamo', 'queja']);
            $table->text('detalle');
            $table->text('pedido')->nullable();
            $table->boolean('conformidad')->default(false);   // sustituye a la firma

            // — gestión del proveedor (arts. 6, 6-A, 6-B) —
            $table->text('acciones')->nullable();
            $table->text('respuesta')->nullable();
            $table->dateTime('respondido_en')->nullable();
            $table->dateTime('vence_en');                     // plazo de respuesta

            // — evidencia —
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('copia_enviada_en')->nullable(); // art. 4-B, cuando haya correo

            $table->timestamps();
            $table->index(['presentado_en']);
            $table->index(['respondido_en', 'vence_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamaciones');
    }
};
