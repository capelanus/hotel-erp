<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ical_feeds', function (Blueprint $table) {
            $table->id();
            $table->string('tipo')->unique();
            $table->text('url');
            $table->boolean('activo')->default(true);
            $table->timestamp('ultimo_intento_at')->nullable();
            $table->timestamp('ultima_sync_ok_at')->nullable();
            $table->text('ultimo_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ical_feeds');
    }
};
