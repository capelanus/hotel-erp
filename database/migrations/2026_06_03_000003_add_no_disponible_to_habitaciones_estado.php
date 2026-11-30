<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE habitaciones MODIFY COLUMN estado ENUM('disponible','ocupada','limpieza','mantenimiento','no_disponible') NOT NULL DEFAULT 'disponible'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE habitaciones MODIFY COLUMN estado ENUM('disponible','ocupada','limpieza','mantenimiento') NOT NULL DEFAULT 'disponible'");
    }
};
