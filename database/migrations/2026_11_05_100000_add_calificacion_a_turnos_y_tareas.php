<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Calificación del turno del recepcionista.
 *
 * - turnos: qué turno fue (mañana/tarde/noche/día), a qué hora tocaba
 *   empezar, cuántos minutos tarde entró y la nota con su desglose.
 * - tareas: a qué turno aplica (null = todos) y un tercer momento, «antes
 *   de entregar el turno».
 * - tarea_completaciones: a qué turno pertenece la marca, para que mañana y
 *   noche del mismo día no se pisen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->string('turno_tipo', 12)->nullable()->after('estado');
            $table->dateTime('hora_programada')->nullable()->after('turno_tipo');
            $table->integer('minutos_tarde')->nullable()->after('hora_programada');
            $table->decimal('calificacion', 5, 1)->nullable()->after('minutos_tarde');
            $table->json('calificacion_detalle')->nullable()->after('calificacion');
        });

        Schema::table('tareas', function (Blueprint $table) {
            $table->string('turno', 12)->nullable()->after('tipo');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tareas MODIFY tipo ENUM('al_llegar','durante_turno','al_cerrar') NOT NULL DEFAULT 'al_llegar'");
        }

        Schema::table('tarea_completaciones', function (Blueprint $table) {
            $table->foreignId('turno_id')->nullable()->after('usuario_id')->constrained('turnos')->nullOnDelete();
            $table->unique(['tarea_id', 'usuario_id', 'fecha_negocio', 'turno_id'], 'tarea_comp_turno_unica');
        });
        // El único por día ya no sirve (mañana y noche comparten día). Tras un
        // rollback lo que queda es un índice normal: se quita el que haya.
        foreach (['tarea_completaciones_tarea_id_usuario_id_fecha_negocio_unique', 'tarea_comp_dia_idx'] as $viejo) {
            if (Schema::hasIndex('tarea_completaciones', $viejo)) {
                Schema::table('tarea_completaciones', fn (Blueprint $table) => $table->dropIndex($viejo));
            }
        }
    }

    public function down(): void
    {
        // Índice normal (no único) para que la clave foránea de tarea_id siga
        // teniendo dónde apoyarse: con las marcas por turno ya puede haber dos
        // del mismo día y un único fallaría. No se borra ninguna marca.
        Schema::table('tarea_completaciones', function (Blueprint $table) {
            $table->index(['tarea_id', 'usuario_id', 'fecha_negocio'], 'tarea_comp_dia_idx');
        });
        Schema::table('tarea_completaciones', function (Blueprint $table) {
            $table->dropForeign(['turno_id']);
            $table->dropUnique('tarea_comp_turno_unica');
            $table->dropColumn('turno_id');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE tareas SET tipo = 'durante_turno' WHERE tipo = 'al_cerrar'");
            DB::statement("ALTER TABLE tareas MODIFY tipo ENUM('al_llegar','durante_turno') NOT NULL DEFAULT 'al_llegar'");
        }
        Schema::table('tareas', fn (Blueprint $table) => $table->dropColumn('turno'));
        Schema::table('turnos', fn (Blueprint $table) => $table->dropColumn(
            ['turno_tipo', 'hora_programada', 'minutos_tarde', 'calificacion', 'calificacion_detalle']));
    }
};
