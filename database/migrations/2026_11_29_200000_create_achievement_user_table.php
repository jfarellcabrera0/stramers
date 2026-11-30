<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Desbloqueos de logros. El slug referencia database/data/logros.json (no hay tabla de logros).
        Schema::create('achievement_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('achievement_slug');
            $table->timestamp('unlocked_at')->useCurrent();

            $table->unique(['user_id', 'achievement_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_user');
    }
};
