<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mig_nacionalidad', function (Blueprint $table) {
            $table->char('iso3', 3)->primary();
            $table->string('nombre_es', 80);
            $table->string('etiqueta_portal', 80); // texto exacto del <select> del portal SIGRHE
            $table->boolean('activo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mig_nacionalidad');
    }
};
