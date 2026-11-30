<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Token personal para el portal del taxista
        Schema::table('taxistas', function (Blueprint $table) {
            $table->string('token', 40)->nullable()->unique()->after('yape');
        });

        // Generar tokens para taxistas existentes
        DB::table('taxistas')->orderBy('id')->each(function ($tx) {
            DB::table('taxistas')->where('id', $tx->id)->update([
                'token' => Str::random(32),
            ]);
        });

        // Pre-avisos de taxistas
        Schema::create('reservas_taxista', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('taxista_id');
            $table->string('habitacion_tipo');
            $table->unsignedTinyInteger('num_huespedes')->default(1);
            $table->text('notas')->nullable();
            $table->enum('estado', ['pendiente', 'confirmada', 'cancelada'])->default('pendiente');
            $table->timestamps();

            $table->foreign('empresa_id')->references('id')->on('empresas')->onDelete('cascade');
            $table->foreign('taxista_id')->references('id')->on('taxistas')->onDelete('cascade');
            $table->index(['empresa_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_taxista');
        Schema::table('taxistas', function (Blueprint $table) {
            $table->dropColumn('token');
        });
    }
};
