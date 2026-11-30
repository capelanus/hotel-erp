<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coffee break en las reservas de Sala de Eventos.
 *
 * Desde el tarifario de noviembre de 2026 el coffee break no es un extra
 * cualquiera: el paquete Dulce y Salado para 10 personas o más hace que la
 * hora de sala baje de S/ 80 a S/ 60. O sea que condiciona el precio de la
 * sala, y por eso vive en la reserva y no en una nota suelta.
 *
 * `coffee_total` se guarda aparte de `total` para poder medir cuánto del
 * ingreso viene de la sala y cuánto de la cocina.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casa_llama_reservas', function (Blueprint $table) {
            $table->string('coffee_break', 24)->nullable()->after('personas');
            $table->decimal('coffee_total', 10, 2)->default(0)->after('precio_hora');
        });
    }

    public function down(): void
    {
        Schema::table('casa_llama_reservas', function (Blueprint $table) {
            $table->dropColumn(['coffee_break', 'coffee_total']);
        });
    }
};
