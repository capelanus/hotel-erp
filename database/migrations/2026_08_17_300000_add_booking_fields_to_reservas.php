<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('origen', 20)->default('admin')->after('estado');
            $table->string('token_confirmacion', 20)->nullable()->unique()->after('origen');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['origen', 'token_confirmacion']);
        });
    }
};
