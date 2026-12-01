<?php

use App\Enums\InvitationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aceptar, rechazar, cancelar y caducar invitaciones (v0.3/05, GAP-047): `match_id` de la partida que crea una aceptada, índices
 * de lectura y, en SQLite y Postgres, un índice único parcial que garantiza «una invitación enviada pendiente por jugador»
 * aunque dos peticiones lleguen a la vez. MySQL no tiene índices parciales: allí lo garantiza el bloqueo del jugador en `Invitations::send`.
 * También añade el índice de `matches.opponent_id` (GAP-043).
 */
return new class extends Migration
{
    private const ONE_PENDING_PER_SENDER = 'match_invitations_one_pending_per_sender';

    public function up(): void
    {
        // La versión anterior permitía varias pendientes y nunca las caducaba: se ordenan antes de crear el índice único.
        DB::table('match_invitations')->where('status', 'pending')->where('expires_at', '<=', now())->update(['status' => InvitationStatus::Expired->value]);
        $keep = DB::table('match_invitations')->where('status', 'pending')->groupBy('from_id')->selectRaw('max(id) as id')->pluck('id')->all();
        DB::table('match_invitations')->where('status', 'pending')->whereNotIn('id', $keep)->update(['status' => InvitationStatus::Cancelled->value]);

        Schema::table('match_invitations', function (Blueprint $table) {
            $table->foreignId('match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->index(['to_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX '.self::ONE_PENDING_PER_SENDER." ON match_invitations (from_id) WHERE status = 'pending'");
        }

        Schema::table('matches', function (Blueprint $table) {
            $table->index('opponent_id');
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropIndex(['opponent_id']);
        });

        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX '.self::ONE_PENDING_PER_SENDER);
        }

        // Sin `match_id` ni los demás estados, el esquema anterior solo entiende las pendientes.
        DB::table('match_invitations')->where('status', '!=', 'pending')->delete();

        Schema::table('match_invitations', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropIndex(['to_id', 'status']);
            $table->dropConstrainedForeignId('match_id');
        });
    }
};
