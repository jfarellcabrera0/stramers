<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expires_at');
            // solo `pending` en v0.3/04; v0.3/05 añade el resto de estados, `match_id` y los índices que lea
            $table->string('status', 10)->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // v0.6/34: `messages.invitation_id` apunta a esta tabla; hay que soltarla antes (Postgres no deja borrar con dependientes).
        if (Schema::hasColumn('messages', 'invitation_id')) {
            Schema::table('messages', fn (Blueprint $table) => $table->dropConstrainedForeignId('invitation_id'));
        }

        Schema::dropIfExists('match_invitations');
    }
};
