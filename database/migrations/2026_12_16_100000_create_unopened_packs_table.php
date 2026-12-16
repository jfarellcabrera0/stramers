<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una fila por sobre regalado. Al abrirlo se marca `opened_at` y la fila se conserva: así «regalar por el mismo motivo»
        // sigue siendo idempotente aunque el jugador ya haya abierto los sobres (v0.6/17).
        Schema::create('unopened_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('pack_type');
            $table->string('reason');
            $table->timestamp('granted_at');
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'reason']);
            $table->index(['user_id', 'opened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unopened_packs');
    }
};
