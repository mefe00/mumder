<?php

use App\Http\Controllers\AlumniStoryController;
use App\Http\Controllers\AlumnusController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PartnerInstitutionController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

// Public content modules (news, events, projects, galleries, bulletins, alumni, partners).
// Required from web.php before the design previews and the fallback.
// The slug is resolved inside each controller: a draft, scheduled or deleted record must answer 404.

Route::prefix('medya')->group(function (): void {
    Route::get('haberler', [PostController::class, 'index'])->name('haberler.index');
    Route::get('haberler/{slug}', [PostController::class, 'show'])->name('haberler.show');
    Route::get('galeri', [GalleryController::class, 'index'])->name('galeri.index');
    Route::get('galeri/{slug}', [GalleryController::class, 'show'])->name('galeri.show');
    Route::get('bulten', [NewsletterController::class, 'index'])->name('bulten.index');
});

Route::prefix('faaliyetler')->group(function (): void {
    Route::get('projeler', [ProjectController::class, 'index'])->name('projeler.index');
    Route::get('projeler/{slug}', [ProjectController::class, 'show'])->name('projeler.show');
    Route::get('etkinlikler', [EventController::class, 'index'])->name('etkinlikler.index');
    Route::get('etkinlikler/{slug}', [EventController::class, 'show'])->name('etkinlikler.show');
});

Route::prefix('mezunlar')->group(function (): void {
    Route::get('degerli-mezunlarimiz', [AlumnusController::class, 'index'])->name('mezunlar.index');
    Route::get('mezun-hikayeleri', [AlumniStoryController::class, 'index'])->name('mezun-hikayeleri.index');
    Route::get('mezun-hikayeleri/{slug}', [AlumniStoryController::class, 'show'])->name('mezun-hikayeleri.show');
    Route::get('anlasmali-kurumlar', [PartnerInstitutionController::class, 'index'])->name('anlasmali-kurumlar.index');
});
