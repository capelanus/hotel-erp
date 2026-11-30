<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_limpieza', function (Blueprint $table) {
            $table->enum('tipo', ['limpieza', 'mantenimiento'])->default('limpieza')->after('empresa_id');
            $table->timestamp('iniciado_at')->nullable()->after('completado_at');
        });

        // Ampliar el enum estado para incluir 'en_curso'
        DB::statement("ALTER TABLE reportes_limpieza MODIFY COLUMN estado ENUM('pendiente','en_curso','completado') DEFAULT 'pendiente'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE reportes_limpieza MODIFY COLUMN estado ENUM('pendiente','completado') DEFAULT 'pendiente'");
        Schema::table('reportes_limpieza', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'iniciado_at']);
        });
    }
};
