<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Front\DynamicFrontPageController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/api/catalog', [CatalogController::class, 'index']);

Route::get('/admin/2fa', [TwoFactorController::class, 'showForm'])->name('2fa.form');
Route::post('/admin/2fa', [TwoFactorController::class, 'verify'])->name('2fa.verify');

Route::get('/{path?}', [DynamicFrontPageController::class, 'show'])
    ->where('path', '^(?!admin($|/)|api($|/)|storage($|/)|up$).*$');
