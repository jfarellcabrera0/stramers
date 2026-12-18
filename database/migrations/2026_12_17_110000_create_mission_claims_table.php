<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una fila por misión recogida en un periodo (`period` = día `2026-12-17` o lunes de la semana). El índice único
        // impide recoger dos veces la misma misión en el mismo periodo (v0.6/45).
        Schema::create('mission_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mission', 40);
            $table->string('period', 10);
            $table->timestamp('claimed_at');

            $table->unique(['user_id', 'mission', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_claims');
    }
};
