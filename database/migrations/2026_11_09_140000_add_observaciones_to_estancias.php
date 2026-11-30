<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('estancias', 'observaciones')) {
            return;
        }
        Schema::table('estancias', function (Blueprint $table) {
            // Notas libres de recepción sobre el huésped durante la estadía.
            $table->text('observaciones')->nullable()->after('monto_deuda');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('estancias', 'observaciones')) {
            return;
        }
        Schema::table('estancias', fn (Blueprint $table) => $table->dropColumn('observaciones'));
    }
};
