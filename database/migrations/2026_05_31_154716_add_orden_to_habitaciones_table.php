<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Habitacion;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->unsignedInteger('orden')->default(0)->after('empresa_id');
        });

        // Seed initial order based on current row id
        Habitacion::orderBy('id')->each(function ($hab, $i) {
            $hab->timestamps = false;
            $hab->update(['orden' => $i + 1]);
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->dropColumn('orden');
        });
    }
};
