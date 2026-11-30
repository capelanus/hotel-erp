<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Habitación con ventana a la calle: un atributo de la habitación, no un tipo
 * nuevo. La 307 es estándar como las demás (misma cama, mismo baño, misma
 * capacidad); lo único que cambia es que da a la calle, y eso se cobra aparte.
 *
 * Por qué un atributo y no un cuarto tipo de habitación: los tipos son la
 * unidad de venta en toda la casa (el motor /reservar, el calendario, el iCal
 * de Booking, la web de marketing). Un cuarto tipo con una sola unidad habría
 * que mantenerlo en los cinco sitios y habría roto el acuerdo de que la web
 * muestra exactamente tres habitaciones.
 *
 * El recargo va en su propia columna de la reserva y NO dentro de precio_noche:
 * si una noche tiene precio de temporada (ver TarifaDiaria::cotizar), el precio
 * del tipo se sobreescribe por completo, y un recargo escondido ahí dentro
 * desaparecería sin que nadie se diera cuenta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->boolean('ventana_calle')->default(false)->after('tipo_cama');
        });

        Schema::table('reservas', function (Blueprint $table) {
            // Total del recargo de la estadía (recargo por noche x noches),
            // ya incluido en `total`. Null = la reserva no lo pidió.
            $table->decimal('recargo_ventana', 8, 2)->nullable()->after('early_checkin_cobro');
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', fn (Blueprint $table) => $table->dropColumn('ventana_calle'));
        Schema::table('reservas', fn (Blueprint $table) => $table->dropColumn('recargo_ventana'));
    }
};
