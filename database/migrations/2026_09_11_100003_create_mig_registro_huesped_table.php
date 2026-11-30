<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mig_registro_huesped', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignId('estancia_id')->constrained('estancias')->onDelete('cascade');
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->onDelete('set null');

            // Identidad (obligatorios para Migraciones; NULL solo se permite en el
            // stub que crea una excepción de supervisor (§5.1) mientras se completa)
            $table->string('tipo_documento', 16)->nullable();
            $table->foreign('tipo_documento')->references('codigo')->on('mig_tipo_documento');
            $table->text('numero_documento')->nullable(); // cifrado a nivel de aplicación (cast encrypted, IV aleatorio -> no buscable/único directo)
            $table->char('numero_documento_hash', 64)->nullable(); // HMAC-SHA256 determinístico del número normalizado, para búsqueda y unicidad
            $table->string('digito_verificador', 4)->nullable();
            $table->date('fecha_caducidad_doc')->nullable();
            $table->char('nacionalidad_iso3', 3)->nullable();
            $table->foreign('nacionalidad_iso3')->references('iso3')->on('mig_nacionalidad');
            $table->string('nombres', 120)->nullable();
            $table->string('apellido_paterno', 80)->nullable();
            $table->string('apellido_materno', 80)->nullable();
            $table->char('sexo', 1)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('telefono', 32)->nullable();
            $table->string('email', 160)->nullable();

            // Estadía (denormalizado desde estancias/habitaciones para el reporte MINCETUR
            // y para conservar el dato tal como estaba al momento del registro)
            $table->date('fecha_ingreso')->nullable();
            $table->date('fecha_salida_prevista')->nullable();
            $table->date('fecha_salida_real')->nullable();
            $table->string('habitacion', 24)->nullable();
            $table->decimal('tarifa_total', 10, 2)->nullable();
            $table->char('moneda', 3)->default('PEN');

            // Evidencia
            $table->text('documento_path')->nullable(); // ruta en disco privado, contenido cifrado
            $table->char('documento_sha256', 64)->nullable();
            $table->integer('documento_bytes')->nullable();

            // Ciclo de cumplimiento
            $table->string('estado', 20)->default('PENDIENTE');
            // PENDIENTE | POR_VENCER | VENCIDO | ENVIADO | NO_APLICA | ANULADO
            $table->timestamp('enviado_at')->nullable();
            $table->foreignId('enviado_por')->nullable()->constrained('usuarios')->onDelete('set null');
            $table->text('constancia_path')->nullable();
            $table->text('observaciones')->nullable();

            // Excepción de supervisor (bloqueo duro saltado)
            $table->boolean('excepcion_supervisor')->default(false);
            $table->foreignId('excepcion_usuario_id')->nullable()->constrained('usuarios')->onDelete('set null');

            // SLA
            $table->boolean('sla_pausado')->default(false);

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->onDelete('set null');

            $table->unique(['estancia_id', 'tipo_documento', 'numero_documento_hash'], 'uq_mig_doc_estadia');
            $table->index('numero_documento_hash');
            $table->index('estado');
            $table->index('fecha_ingreso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mig_registro_huesped');
    }
};
