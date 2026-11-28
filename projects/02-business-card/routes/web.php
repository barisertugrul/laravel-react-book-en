<?php

use App\Http\Controllers\CardController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PublicCardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Public card page: /c/zoe-bronte
// missing(): runs instead of a 404 when no card has this address. If the address has changed,
// it redirects permanently (301), so printed QR codes and shared links keep working.
Route::get('c/{card:slug}', [PublicCardController::class, 'show'])
    ->name('cards.public')
    ->missing(fn (Request $request) => PublicCardController::redirectFromOldSlug($request, 'cards.public'));
Route::get('c/{card:slug}/vcard', [PublicCardController::class, 'vcard'])
    ->name('cards.vcard')
    ->missing(fn (Request $request) => PublicCardController::redirectFromOldSlug($request, 'cards.vcard'));

Route::middleware(['auth', 'verified'])->group(function () {
    // After signing in, users go straight to their cards.
    Route::redirect('dashboard', '/cards')->name('dashboard');

    Route::resource('cards', CardController::class)->except(['show']);

    Route::get('plan', [PlanController::class, 'show'])->name('plan.show');
    Route::put('plan', [PlanController::class, 'update'])->name('plan.update');
});

require __DIR__.'/settings.php';
