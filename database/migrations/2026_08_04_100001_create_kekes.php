<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kekes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nombre')->default('Queque del día');
            $table->integer('total_tajadas');
            $table->decimal('precio_tajada', 8, 2);
            $table->text('notas')->nullable();
            $table->enum('estado', ['activo', 'cerrado'])->default('activo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kekes');
    }
};
