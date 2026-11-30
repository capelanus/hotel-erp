<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Los eventos que llegan por iCal (Booking.com) dejan de ser filas sueltas
 * en ical_bloqueos y pasan a ser reservas de verdad: se ven en la bandeja,
 * en el calendario y en el historial. El UID del evento es la llave para
 * reconciliar en cada sincronización.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('ical_uid', 255)->nullable()->unique()->after('token_confirmacion');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropUnique(['ical_uid']);
            $table->dropColumn('ical_uid');
        });
    }
};
