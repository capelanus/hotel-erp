<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->unsignedBigInteger('taxista_id')->nullable()->after('usuario_id');
            $table->foreign('taxista_id')->references('id')->on('taxistas')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->dropForeign(['taxista_id']);
            $table->dropColumn('taxista_id');
        });
    }
};