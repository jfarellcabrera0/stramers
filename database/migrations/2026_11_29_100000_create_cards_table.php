<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name')->unique();
            $table->string('category');
            $table->string('rarity');
            $table->unsignedTinyInteger('cost');
            $table->unsignedTinyInteger('atk')->nullable();
            $table->unsignedTinyInteger('hp')->nullable();
            $table->string('text', 255)->default('');
            $table->boolean('obtainable')->default(false);
            $table->boolean('is_token')->default(false);
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
