<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keke_ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keke_id')->constrained('kekes')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas');
            $table->integer('tajadas')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keke_ventas');
    }
};
