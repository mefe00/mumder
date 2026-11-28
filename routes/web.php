<?php

use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/onizleme/{type}/{id}', PreviewController::class)
    ->middleware('signed')
    ->name('preview');
