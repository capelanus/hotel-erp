<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_tipo_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('tipo')->unique();
            $table->boolean('oculto')->default(false);
            $table->string('actualizado_por')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_tipo_overrides');
    }
};
