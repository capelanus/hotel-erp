<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rol «casallama»: la administración del salón de eventos. Es un usuario de
 * fuera del hostal que solo entra a Sala de Eventos (ver LimitarCasaLlama).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin','empleado','recepcionista','limpieza','casallama') DEFAULT 'empleado'");
    }

    public function down(): void
    {
        // Nadie con ese rol puede quedar: MySQL truncaría el valor.
        DB::table('usuarios')->where('rol', 'casallama')->update(['rol' => 'empleado']);
        DB::statement("ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin','empleado','recepcionista','limpieza') DEFAULT 'empleado'");
    }
};
