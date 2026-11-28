<?php

use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PrivateMediaController;
use App\Http\Controllers\RedirectFallbackController;
use App\Http\Middleware\AuthenticatePanelFile;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/onizleme/{type}/{id}', PreviewController::class)
    ->middleware('signed')
    ->name('preview');

// Private files (applicant attachments): signed, short-lived, logged-in only (auth, guests go to the panel login) and authorised by the owning record's policy.
Route::get('/panel-dosya/{media}', PrivateMediaController::class)
    ->middleware(['signed', AuthenticatePanelFile::class])
    ->name('private-media');

// Keep last: unknown paths are looked up in the redirect table, everything else is a 404.
Route::fallback(RedirectFallbackController::class);
