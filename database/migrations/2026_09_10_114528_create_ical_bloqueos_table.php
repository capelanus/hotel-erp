<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ical_bloqueos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ical_feed_id')->constrained('ical_feeds')->onDelete('cascade');
            $table->string('uid');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->timestamps();

            $table->unique(['ical_feed_id', 'uid']);
            $table->index(['fecha_inicio', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ical_bloqueos');
    }
};
