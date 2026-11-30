<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GAP-031: índice único sobre lower(nick), para que dos registros simultáneos no creen «Ana» y «ana».
 * El índice único antiguo (`users_nick_unique`, sensible a mayúsculas) se mantiene.
 *
 * `CREATE UNIQUE INDEX ... ON users (lower(nick))` es válido tal cual en SQLite (3.9+) y Postgres.
 * MySQL/MariaDB no se usan: su colación por defecto ya compara sin distinguir mayúsculas, así que el
 * índice antiguo ya da la garantía y aquí no se crea nada (su sintaxis de índice funcional es otra).
 * Esa garantía en MySQL depende de DB_COLLATION (por defecto utf8mb4_unicode_ci; con una colación _bin se
 * pierde). OT-004 deja la base de producción sin decidir (Postgres según arquitectura.md).
 */
return new class extends Migration
{
    private const INDEX = 'users_nick_lower_unique';

    public function up(): void
    {
        if ($this->skipsDriver()) {
            return;
        }

        $duplicated = DB::table('users')
            ->whereNotNull('nick')
            ->selectRaw('lower(nick) as folded')
            ->groupByRaw('lower(nick)')
            ->havingRaw('count(*) > 1')
            ->orderBy('folded')
            ->pluck('folded');

        if ($duplicated->isNotEmpty()) {
            throw new RuntimeException(
                'No se puede crear el índice único sobre lower(nick): hay nicks que solo difieren en mayúsculas ('
                .$duplicated->implode(', ').'). Resuélvelos a mano y vuelve a migrar; esta migración ha dejado los datos sin tocar.'
            );
        }

        DB::statement('CREATE UNIQUE INDEX '.self::INDEX.' ON users (lower(nick))');
    }

    public function down(): void
    {
        if ($this->skipsDriver()) {
            return;
        }

        Schema::table('users', fn ($table) => $table->dropIndex(self::INDEX));
    }

    private function skipsDriver(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
