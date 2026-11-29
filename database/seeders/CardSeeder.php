<?php

namespace Database\Seeders;

use App\Models\Card;
use Illuminate\Database\Seeder;

class CardSeeder extends Seeder
{
    /**
     * Siembra el catálogo desde database/data/cartas.json.
     * Las cartas se identifican por su slug y solo se crean las que faltan (OT-005).
     * GAP-001: las invocaciones llevan coste 0 porque el prototipo no les da coste.
     */
    public function run(): void
    {
        $cards = json_decode(file_get_contents(database_path('data/cartas.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach ($cards as $card) {
            Card::firstOrCreate(['slug' => $card['slug']], $card);
        }
    }
}
