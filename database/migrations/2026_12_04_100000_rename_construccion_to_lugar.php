<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** La categoría «Construcción» pasa a «Lugar» (CAP19-F02-AC01). Los slugs de las cartas no cambian. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('cards')->where('category', 'construccion')->update(['category' => 'lugar']);
    }

    public function down(): void
    {
        DB::table('cards')->where('category', 'lugar')->update(['category' => 'construccion']);
    }
};
