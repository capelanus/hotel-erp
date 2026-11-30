<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->decimal('precio_taxi', 10, 2)->nullable()->after('precio_noche');
            $table->decimal('precio_hora', 10, 2)->nullable()->after('precio_taxi');
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->dropColumn(['precio_taxi', 'precio_hora']);
        });
    }
};
