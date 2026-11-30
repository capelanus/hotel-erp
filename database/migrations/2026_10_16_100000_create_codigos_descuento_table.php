<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Códigos de descuento de un solo uso para reservas hechas en la web.
 * El administrador los genera con el porcentaje que elija; el primer
 * huésped que reserva con un código lo consume y ya no vuelve a servir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codigos_descuento', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->default(1);
            $table->string('codigo', 20)->unique();
            $table->decimal('porcentaje', 5, 2);
            $table->string('nota', 150)->nullable();          // para quién / por qué
            $table->date('vence_el')->nullable();             // último día en que sirve
            $table->foreignId('creado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('usado_at')->nullable();
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->timestamp('anulado_at')->nullable();
            $table->foreignId('anulado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('reservas', function (Blueprint $table) {
            $table->foreignId('codigo_descuento_id')->nullable()->after('total')
                ->constrained('codigos_descuento')->nullOnDelete();
            $table->decimal('descuento_porcentaje', 5, 2)->nullable()->after('codigo_descuento_id');
            $table->decimal('descuento_monto', 10, 2)->nullable()->after('descuento_porcentaje');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('codigo_descuento_id');
            $table->dropColumn(['descuento_porcentaje', 'descuento_monto']);
        });
        Schema::dropIfExists('codigos_descuento');
    }
};
