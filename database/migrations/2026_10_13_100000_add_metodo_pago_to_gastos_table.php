<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Con qué se pagó cada gasto. Hasta ahora no se guardaba y el cierre de caja
 * daba por hecho que todo gasto salía del efectivo del cajón. La comisión del
 * taxista, en cambio, a veces se le paga por Yape aunque el huésped haya
 * pagado en efectivo, o al revés.
 *
 * Los gastos ya registrados quedan como 'efectivo', que es como los venía
 * contando el sistema: ningún cierre pasado cambia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->string('metodo_pago', 20)->default('efectivo')->after('monto');
        });
    }

    public function down(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });
    }
};
