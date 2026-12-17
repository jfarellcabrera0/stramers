<?php

use App\Models\User;
use App\Services\FriendCodes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('friend_code', 20)->nullable()->unique()->after('nick');
        });

        // Los jugadores que ya existen reciben su código.
        $codes = new FriendCodes;
        User::whereNull('friend_code')->each(function (User $user) use ($codes) {
            User::whereKey($user->id)->update(['friend_code' => $codes->generate()]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['friend_code']);
            $table->dropColumn('friend_code');
        });
    }
};
