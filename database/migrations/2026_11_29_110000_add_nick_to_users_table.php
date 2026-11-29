<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nick', 20)->nullable()->unique()->after('name');
        });

        // Los jugadores que ya existían reciben un nick provisional (user<id>).
        DB::table('users')->whereNull('nick')->orderBy('id')->each(function ($user) {
            DB::table('users')->where('id', $user->id)->update(['nick' => 'user'.$user->id]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nick']);
            $table->dropColumn('nick');
        });
    }
};
