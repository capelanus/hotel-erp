<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->decimal('desayuno_precio', 8, 2)->nullable()->after('desayuno_agrandado');
        });
    }

    public function down(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->dropColumn('desayuno_precio');
        });
    }
};
