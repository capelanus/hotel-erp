<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mig_tipo_documento', function (Blueprint $table) {
            $table->string('codigo', 16)->primary(); // 'PAS', 'CE', 'CPP', 'PTP', 'DNI_EXT'
            $table->string('nombre', 80);
            $table->string('aplica_a', 16); // 'TURISTA' | 'RESIDENTE' | 'AMBOS'
            $table->string('regex', 120)->nullable();
            $table->boolean('requiere_pais')->default(true);
            $table->boolean('activo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mig_tipo_documento');
    }
};
