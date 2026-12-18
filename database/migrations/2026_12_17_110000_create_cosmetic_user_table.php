<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cosmetic_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Slug del catálogo de `config/stramers.php`; los desbloqueados por nivel entran al equiparse.
            $table->string('cosmetic', 40);
            $table->boolean('equipped')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'cosmetic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cosmetic_user');
    }
};
