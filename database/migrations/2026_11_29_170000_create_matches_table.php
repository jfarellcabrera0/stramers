<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Si se borra el mazo, la partida se conserva en el historial.
            $table->foreignId('deck_id')->nullable()->constrained()->nullOnDelete();
            $table->string('result', 4); // win | lose | draw
            $table->unsignedSmallInteger('turns');
            $table->unsignedBigInteger('seed');
            $table->timestamp('created_at')->useCurrent();

            // Reenviar la misma partida (reintentos de red) no la duplica.
            $table->unique(['user_id', 'seed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
