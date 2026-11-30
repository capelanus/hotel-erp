<?php

use App\Support\CodigoReserva;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Código corto de reserva, el que el huésped dicta al llegar.
 *
 * Hasta ahora solo las reservas hechas por la web tenían token_confirmacion,
 * y ese token es largo porque va en una URL pública. Las reservas tomadas por
 * WhatsApp o por teléfono no tenían ningún identificador que el huésped
 * pudiera leer en voz alta, así que en recepción se buscaba por nombre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('codigo', 12)->nullable()->unique()->after('id');
        });

        // Las reservas que ya existen también necesitan su código: el huésped
        // puede pedir su voucher de una reserva tomada la semana pasada.
        $usados = [];
        DB::table('reservas')->whereNull('codigo')->orderBy('id')
            ->select('id')->chunkById(500, function ($filas) use (&$usados) {
                foreach ($filas as $fila) {
                    do {
                        $codigo = CodigoReserva::generar();
                    } while (isset($usados[$codigo]));

                    $usados[$codigo] = true;
                    DB::table('reservas')->where('id', $fila->id)->update(['codigo' => $codigo]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
