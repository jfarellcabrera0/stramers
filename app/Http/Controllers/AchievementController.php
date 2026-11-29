<?php

namespace App\Http\Controllers;

use App\Services\Achievements;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    /** Pantalla «Logros»: la lista completa, con la fecha de los desbloqueados y el contador. */
    public function index(Request $request, Achievements $achievements): Response
    {
        $unlocked = $achievements->unlockedAt($request->user());

        $list = $achievements->all()->values()->map(fn (array $a) => [
            'slug' => $a['slug'],
            'name' => $a['name'],
            'description' => $a['description'],
            'icon' => $a['icon'],
            'reward' => $a['reward'],
            'unlocked_at' => ($at = $unlocked->get($a['slug'])) ? Carbon::parse($at)->toIso8601String() : null,
        ])->all();

        return Inertia::render('Achievements/Index', [
            'achievements' => $list,
            'unlockedCount' => $unlocked->count(),
            'total' => count($list),
        ]);
    }
}
