<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cuenta de la estancia: lo que vale (cargos) frente a lo que pagó (pagos).
 *
 * Hasta ahora la deuda era un número suelto que se escribía al hacer el
 * check-in y solo bajaba con "Cobrar deuda". Un pago registrado por otra vía
 * (una renovación, "Agregar pago") no la tocaba, y una renovación que añadía
 * noches tampoco la subía. Con el huésped que paga día a día eso dejó deudas
 * fantasma y cobros dobles (hab. 201, estancia #1057).
 *
 * Desde aquí la deuda sale de la cuenta: saldo = Σ cargos − Σ pagos, y
 * monto_deuda/tipo_deuda quedan como copia de ese saldo para las vistas.
 *
 * El relleno abre la cuenta de cada estancia con un cargo "inicial" igual a
 * lo pagado más la deuda que tiene hoy (o menos lo que el hotel debe), de
 * modo que ninguna deuda visible cambia al migrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos_estancia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estancia_id')->constrained('estancias')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('concepto', 30);
            $table->string('descripcion')->nullable();
            $table->decimal('monto', 10, 2);
            // Renovación del historial que originó el cargo, para poder
            // editarla o eliminarla y ajustar la cuenta en consecuencia.
            $table->unsignedBigInteger('historial_id')->nullable()->index();
            $table->timestamps();
        });

        DB::statement("
            INSERT INTO cargos_estancia (estancia_id, usuario_id, concepto, descripcion, monto, created_at, updated_at)
            SELECT e.id,
                   NULL,
                   'inicial',
                   'Saldo al abrir la cuenta (pagado + deuda registrada)',
                   ROUND(
                       COALESCE((SELECT SUM(p.monto) FROM pagos_estancia p WHERE p.estancia_id = e.id), 0)
                       + CASE
                             WHEN e.tipo_deuda = 'cliente_debe' THEN COALESCE(e.monto_deuda, 0)
                             WHEN e.tipo_deuda = 'hotel_debe'   THEN -COALESCE(e.monto_deuda, 0)
                             ELSE 0
                         END
                   , 2),
                   e.created_at,
                   e.created_at
            FROM estancias e
        ");
    }

    public function down(): void
    {
        // monto_deuda/tipo_deuda nunca dejaron de existir: al quitar la
        // cuenta, las vistas siguen leyendo el último saldo copiado allí.
        Schema::dropIfExists('cargos_estancia');
    }
};
