<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->decimal('comision_taxi', 10, 2)->nullable()->after('monto_deuda');
        });
    }

    public function down(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->dropColumn('comision_taxi');
        });
    }
};
