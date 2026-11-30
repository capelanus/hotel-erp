<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->boolean('desayuno')->default(false)->after('precio_primera_noche');
            $table->tinyInteger('desayuno_cantidad')->unsigned()->nullable()->after('desayuno');
            $table->time('desayuno_hora')->nullable()->after('desayuno_cantidad');
            $table->tinyInteger('desayuno_agrandado')->unsigned()->nullable()->after('desayuno_hora');
        });
    }

    public function down(): void
    {
        Schema::table('estancias', function (Blueprint $table) {
            $table->dropColumn(['desayuno', 'desayuno_cantidad', 'desayuno_hora', 'desayuno_agrandado']);
        });
    }
};
