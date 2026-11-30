<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('casa_llama_reservas', 'documento_cliente')) {
            return;
        }
        Schema::table('casa_llama_reservas', function (Blueprint $table) {
            // DNI / CE / RUC de quien firma el contrato de uso de la sala.
            $table->string('documento_cliente', 20)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('casa_llama_reservas', 'documento_cliente')) {
            return;
        }
        Schema::table('casa_llama_reservas', fn (Blueprint $table) => $table->dropColumn('documento_cliente'));
    }
};
