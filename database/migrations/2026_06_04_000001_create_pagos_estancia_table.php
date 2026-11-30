<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_estancia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estancia_id')->constrained('estancias')->cascadeOnDelete();
            $table->foreignId('recepcionista_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->enum('metodo_pago', ['efectivo', 'yape_plin', 'pos']);
            $table->decimal('monto', 10, 2);
            $table->timestamps();

            $table->index('estancia_id');
            $table->index('recepcionista_id');
            $table->index('created_at');
        });

        // Backfill: una fila por estancia que ya tenía un pago registrado
        DB::statement("
            INSERT INTO pagos_estancia (estancia_id, recepcionista_id, metodo_pago, monto, created_at, updated_at)
            SELECT id, recepcionista_id, metodo_pago, monto_cancelado, created_at, created_at
            FROM estancias
            WHERE metodo_pago IS NOT NULL
              AND monto_cancelado IS NOT NULL
              AND monto_cancelado > 0
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_estancia');
    }
};
