<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // v0.6/34: un mensaje puede ser texto, una carta compartida o un reto (invitación) a una partida.
        Schema::table('messages', function (Blueprint $table) {
            $table->string('kind', 12)->default('text')->after('recipient_id');
            $table->foreignId('card_id')->nullable()->after('kind')->constrained('cards')->nullOnDelete();
            $table->foreignId('invitation_id')->nullable()->after('card_id')->constrained('match_invitations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invitation_id');
            $table->dropConstrainedForeignId('card_id');
            $table->dropColumn('kind');
        });
    }
};
