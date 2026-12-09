<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PrivateMediaController;
use App\Http\Controllers\PublicApplicationController;
use App\Http\Controllers\SearchIndexController;
use App\Http\Controllers\SiteIconController;
use App\Http\Controllers\VisualLayoutPreviewController;
use App\Http\Middleware\AuthenticatePanelFile;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/robots.txt', [SearchIndexController::class, 'robots']);
Route::get('/sitemap.xml', [SearchIndexController::class, 'sitemap']);
Route::get('/favicon.ico', SiteIconController::class)->name('site.favicon');

Route::post('/form-gonder/{page}', PublicApplicationController::class)
    ->whereNumber('page')->middleware('throttle:public-applications')->name('applications.store');

Route::get('/onizleme/tasarim/{target}', VisualLayoutPreviewController::class)
    ->where('target', 'home|page-[1-9][0-9]{0,18}')
    ->name('visual-editor.preview');

Route::get('/onizleme/{type}/{id}', PreviewController::class)
    ->middleware('signed')
    ->name('preview');

// Private files (applicant attachments): signed, short-lived, logged-in only (auth, guests go to the panel login) and authorised by the owning record's policy.
Route::get('/panel-dosya/{media}', PrivateMediaController::class)
    ->middleware(['signed', AuthenticatePanelFile::class])
    ->name('private-media');

// Public content modules (news, events, projects, galleries, alumni ...).
require __DIR__.'/icerik.php';

// Local-only design previews (404 elsewhere); before the fallback so they never reach the redirect table.
require __DIR__.'/onizleme.php';

// Keep last: a published fixed page by its path, else the redirect table, else a 404.
Route::fallback(PageController::class);
