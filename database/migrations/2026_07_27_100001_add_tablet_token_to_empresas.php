<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('tablet_token', 40)->nullable()->unique()->after('direccion');
        });

        DB::table('empresas')->orderBy('id')->each(function ($e) {
            DB::table('empresas')->where('id', $e->id)->update([
                'tablet_token' => Str::random(32),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('tablet_token');
        });
    }
};
