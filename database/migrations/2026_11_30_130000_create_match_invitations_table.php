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
            // pending | accepted | declined | cancelled | expired (App\Enums\InvitationStatus)
            $table->string('status', 10)->default('pending');
            // La partida que nace al aceptar (v0.3/05); si se borra, la invitación se conserva.
            $table->foreignId('match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->timestamps();

            // «¿Qué invitaciones pendientes he recibido?» y «¿ya he invitado a este amigo?».
            $table->index(['to_id', 'status', 'expires_at']);
            $table->index(['from_id', 'to_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_invitations');
    }
};
