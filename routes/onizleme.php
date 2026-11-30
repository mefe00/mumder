<?php

use App\Http\Controllers\OnizlemeController;
use App\Http\Middleware\LocalOnly;
use Illuminate\Support\Facades\Route;

// Local-only design previews. Nothing under /_onizleme/ may reach the redirect fallback:
// the catch-all at the end answers 404 for every value the routes above do not accept.
Route::middleware(LocalOnly::class)->prefix('_onizleme')->name('onizleme.')->group(function (): void {
    Route::get('cerceve/{genislik}', [OnizlemeController::class, 'cerceve'])
        ->whereIn('genislik', ['375', '768', '1024', '1366', '1920'])
        ->name('cerceve');

    Route::get('ana-sayfa/{yon}', [OnizlemeController::class, 'anaSayfa'])
        ->whereIn('yon', ['a', 'b', 'c', 'd'])
        ->name('ana-sayfa');

    Route::get('bilesenler', [OnizlemeController::class, 'bilesenler'])->name('bilesenler');

    Route::any('{any?}', fn () => abort(404))->where('any', '.*')->name('bilinmeyen');
});
