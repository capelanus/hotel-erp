<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ampliar el enum de rol para incluir 'limpieza'
        DB::statement("ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin','empleado','recepcionista','limpieza') DEFAULT 'empleado'");

        // Añadir campo observaciones a habitaciones
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->text('observaciones')->nullable()->after('precio_hora');
        });
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin','empleado','recepcionista') DEFAULT 'empleado'");

        Schema::table('habitaciones', function (Blueprint $table) {
            $table->dropColumn('observaciones');
        });
    }
};
