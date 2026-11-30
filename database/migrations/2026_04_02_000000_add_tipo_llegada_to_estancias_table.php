<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->string('tipo_llegada')->nullable()->after('estado');
            // valores: walkin, booking, taxi, horas
        });
    }

    public function down(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->dropColumn('tipo_llegada');
        });
    }
};
