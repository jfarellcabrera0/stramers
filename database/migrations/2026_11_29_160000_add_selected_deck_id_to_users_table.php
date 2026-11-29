<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Si se borra el mazo seleccionado, el jugador se queda sin mazo seleccionado (CAP06-F02-AC03).
            $table->foreignId('selected_deck_id')->nullable()->after('coins')
                ->constrained('decks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selected_deck_id');
        });
    }
};
