<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El numero de documento del huesped se guardaba dentro de notas_huesped
 * (un TEXT libre) porque el input del formulario web no tenia atributo name
 * y un listener de JS lo anteponia con el prefijo "Doc: ". notas_huesped se
 * imprime en /reservar/confirmacion/{token}, una pagina publica: el documento
 * de identidad acababa expuesto. Pasa a columna propia, que nunca se muestra
 * fuera del ERP autenticado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('documento_huesped', 30)->nullable()->after('email_huesped');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn('documento_huesped');
        });
    }
};
