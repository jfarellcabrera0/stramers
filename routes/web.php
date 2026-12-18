<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\Admin\CardController as AdminCardController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionDeckController;
use App\Http\Controllers\CosmeticController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\FavoriteCardController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\GiftedPackController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchHeartbeatController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RematchController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TutorialController;
use App\Services\CatalogExpansions;
use App\Services\DifficultyRecord;
use App\Services\MatchLifecycle;
use App\Services\Progression;
use App\Services\TutorialOffer;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/menu', fn (Request $request) => Inertia::render('Menu', [
        // Nombre del mazo seleccionado, o null si no tiene (CAP06-F03-AC02).
        'selectedDeck' => $request->user()->selectedDeck()->value('name'),
        // Id de la partida en curso (CAP11-F01-AC10), o null: el menú ofrece «Continuar partida».
        'currentMatch' => app(MatchLifecycle::class)->current($request->user())?->id,
        // Victorias y derrotas totales (CAP08-F02-AC01): solo cuentan las partidas válidas, las terminadas en el servidor (CAP11-F01-AC12).
        'record' => $request->user()->matches()
            ->valid()
            ->selectRaw("coalesce(sum(case when result = 'win' then 1 else 0 end), 0) as wins, coalesce(sum(case when result = 'lose' then 1 else 0 end), 0) as losses")
            ->first()->only(['wins', 'losses']),
        // Dificultad propuesta (CAP12-F01-AC01). Las V/D por dificultad viven en «Mi perfil» (CAP20-F01-AC02).
        'suggestedDifficulty' => app(DifficultyRecord::class)->suggested($request->user()),
        // Nivel y barra de experiencia (CAP13-F01-AC02).
        'progress' => app(Progression::class)->progressFor((int) $request->user()->xp),
        // Se ofrece el tutorial a quien no lo ha completado ni saltado, salvo con una partida en curso que no sea la suya (CAP22-F01-AC01, GAP-082).
        'tutorialOffer' => app(TutorialOffer::class)->shouldOffer($request->user()),
        // Expansiones con cartas en el catálogo (v0.6/55): Inicio solo anuncia estas.
        'catalogExpansions' => app(CatalogExpansions::class)->ids(),
    ]))->name('menu');

    // «Más» de la barra inferior (CAP20-F02-AC01): lista de enlaces; el servidor no le pasa datos propios.
    Route::get('/mas', fn () => Inertia::render('More'))->name('more');
    Route::get('/ajustes', fn () => Inertia::render('Settings/Index'))->name('settings.index'); // v0.6/09

    // El dashboard de Jetstream se sustituye por el menú principal (CAP07-F01-AC01).
    Route::redirect('/dashboard', '/menu')->name('dashboard');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/cartas', [AdminCardController::class, 'index'])->name('cards.index');
        Route::get('/cartas/nueva', [AdminCardController::class, 'create'])->name('cards.create');
        Route::post('/cartas', [AdminCardController::class, 'store'])->name('cards.store');
        Route::get('/cartas/{card}/editar', [AdminCardController::class, 'edit'])->name('cards.edit');
        Route::put('/cartas/{card}', [AdminCardController::class, 'update'])->name('cards.update');
    });

    Route::get('/coleccion', [CollectionController::class, 'index'])->name('collection.index');
    Route::post('/coleccion/{card:slug}/anadir-al-mazo', [CollectionDeckController::class, 'store'])->name('collection.add-to-deck');
    Route::get('/mazos', [DeckController::class, 'index'])->name('decks.index');
    Route::get('/mazos/nuevo', [DeckController::class, 'create'])->name('decks.create');
    Route::post('/mazos', [DeckController::class, 'store'])->name('decks.store');
    Route::get('/mazos/{deck}/editar', [DeckController::class, 'edit'])->name('decks.edit');
    Route::put('/mazos/{deck}', [DeckController::class, 'update'])->name('decks.update');
    Route::delete('/mazos/{deck}', [DeckController::class, 'destroy'])->name('decks.destroy');
    Route::post('/mazos/{deck}/seleccionar', [DeckController::class, 'select'])->name('decks.select');

    // Empezar o repetir (siempre una partida nueva) y saltar el tutorial (CAP22-F01-AC03). «Más» lo muestra si existe `tutorial.store` (GAP-071, GAP-082).
    Route::post('/tutorial', [TutorialController::class, 'store'])->middleware('throttle:match')->name('tutorial.store');
    Route::post('/tutorial/saltar', [TutorialController::class, 'skip'])->middleware('throttle:match')->name('tutorial.skip');
    Route::post('/partidas', [MatchController::class, 'store'])->middleware('throttle:match')->name('match.store');
    Route::get('/partidas/{match}', [MatchController::class, 'show'])->middleware('throttle:match-poll')->name('match.show');
    Route::post('/partidas/{match}/revancha', [RematchController::class, 'store'])->middleware('throttle:invitations')->name('match.rematch');
    Route::post('/partidas/{match}/acciones', [MatchController::class, 'act'])->middleware('throttle:match-actions')->name('match.act');
    Route::post('/partidas/{match}/latido', MatchHeartbeatController::class)->middleware('throttle:match-heartbeat')->name('match.heartbeat');

    Route::get('/amigos', [FriendController::class, 'index'])->name('friends.index');
    Route::post('/amigos/solicitudes', [FriendController::class, 'storeRequest'])->middleware('throttle:friend-requests')->name('friends.requests.store');
    Route::post('/amigos/solicitudes/{friendRequest}/aceptar', [FriendController::class, 'accept'])->name('friends.requests.accept');
    Route::delete('/amigos/{nick}', [FriendController::class, 'destroy'])->name('friends.destroy');
    Route::post('/amigos/{nick}/invitar', [InvitationController::class, 'store'])->middleware('throttle:invitations')->name('friends.invite');
    Route::middleware('throttle:invitation-responses')->group(function () {
        Route::post('/invitaciones/{invitation}/aceptar', [InvitationController::class, 'accept'])->whereNumber('invitation')->name('invitations.accept');
        Route::post('/invitaciones/{invitation}/rechazar', [InvitationController::class, 'decline'])->whereNumber('invitation')->name('invitations.decline');
        Route::post('/invitaciones/{invitation}/cancelar', [InvitationController::class, 'cancel'])->whereNumber('invitation')->name('invitations.cancel');
    });
    Route::post('/amigos/solicitudes/{friendRequest}/rechazar', [FriendController::class, 'reject'])->name('friends.requests.reject');
    Route::get('/mensajes/{nick}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/mensajes/{nick}', [MessageController::class, 'store'])->middleware('throttle:messages')->name('messages.store');
    Route::post('/mensajes/{nick}/carta', [MessageController::class, 'storeCard'])->middleware('throttle:messages')->name('messages.card');
    Route::post('/mensajes/{nick}/reto', [MessageController::class, 'storeChallenge'])->middleware('throttle:invitations')->name('messages.challenge');
    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notifications.index');
    Route::delete('/notificaciones/{id}', [NotificationController::class, 'destroy'])->whereUuid('id')->name('notifications.destroy');

    Route::get('/tienda', [ShopController::class, 'index'])->name('shop.index');
    Route::post('/tienda/sobres/{type}', [ShopController::class, 'open'])->name('shop.packs.open');
    Route::post('/tienda/cosmeticos/{slug}/comprar', [CosmeticController::class, 'buy'])->name('shop.cosmetics.buy'); // v0.6/46
    Route::post('/tienda/cosmeticos/{slug}/equipar', [CosmeticController::class, 'equip'])->name('shop.cosmetics.equip');
    Route::post('/sobres/{pack}/abrir', [GiftedPackController::class, 'open'])->whereNumber('pack')->name('packs.open');

    Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');

    // Perfil público: nick de formato válido o 404 (GAP-030).
    Route::get('/jugadores/{nick}', [ProfileController::class, 'show'])->where('nick', '[A-Za-z0-9_]{3,20}')->middleware('throttle:profiles')->name('players.show');

    Route::put('/favoritas', [FavoriteCardController::class, 'update'])->name('profile.favorites.update'); // v0.6/33

    Route::get('/misiones', [MissionController::class, 'index'])->name('missions.index'); // v0.6/45
    Route::post('/misiones/{mission}/recoger', [MissionController::class, 'claim'])->where('mission', '[a-z0-9_]+')->name('missions.claim');

    Route::get('/logros', [AchievementController::class, 'index'])->name('achievements.index');
});
