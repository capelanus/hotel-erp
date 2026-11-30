<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos de Sala de Eventos, uno por cobro.
 *
 * Hasta ahora la reserva tenía un solo campo `adelanto`: no se sabía cuándo
 * ni cómo se cobró cada parte (la mitad al reservar, el resto el día del
 * evento, a veces en dos o tres Yapes). Con la administración del salón en
 * manos propias hace falta la trazabilidad completa.
 *
 * `casa_llama_reservas.adelanto` se conserva y pasa a ser la SUMA de los
 * pagos vigentes, así todo lo que ya lo leía sigue cuadrando. Un pago nunca
 * se borra: se anula con motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casa_llama_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('casa_llama_reservas')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('monto', 10, 2);
            // efectivo | yape_plin | transferencia | pos | otro
            $table->string('metodo', 20)->default('yape_plin');
            // adelanto | saldo | extra | otro
            $table->string('concepto', 20)->default('adelanto');
            $table->string('referencia', 80)->nullable();
            $table->string('notas', 300)->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('anulado_at')->nullable();
            $table->string('anulado_motivo', 200)->nullable();
            $table->timestamps();

            $table->index(['reserva_id', 'anulado_at']);
            $table->index('fecha');
        });

        // Lo cobrado hasta hoy pasa a ser un pago con fecha de la reserva,
        // para que los reportes no arranquen con un agujero.
        $hoy = now('America/Lima')->toDateString();
        foreach (DB::table('casa_llama_reservas')->where('adelanto', '>', 0)->get() as $r) {
            DB::table('casa_llama_pagos')->insert([
                'reserva_id' => $r->id,
                'fecha'      => substr((string) $r->created_at, 0, 10) ?: $hoy,
                'monto'      => $r->adelanto,
                'metodo'     => self::metodo($r->metodo_pago),
                'concepto'   => 'adelanto',
                'notas'      => 'Migrado del campo adelanto' . ($r->metodo_pago ? " ({$r->metodo_pago})" : ''),
                'usuario_id' => $r->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('casa_llama_pagos');
    }

    private static function metodo(?string $texto): string
    {
        $t = mb_strtolower((string) $texto);
        return match (true) {
            str_contains($t, 'yape') || str_contains($t, 'plin') => 'yape_plin',
            str_contains($t, 'transf') || str_contains($t, 'bcp') || str_contains($t, 'interbank') => 'transferencia',
            str_contains($t, 'efect') || str_contains($t, 'cash') => 'efectivo',
            str_contains($t, 'pos') || str_contains($t, 'tarjeta') => 'pos',
            default => 'otro',
        };
    }
};
