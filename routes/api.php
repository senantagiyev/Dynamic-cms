<?php

use App\Http\Controllers\Api\Cms\DynamicEntityApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('cms')->middleware(['throttle:cms-api'])->group(function (): void {
    Route::get('/{entitySlug}', [DynamicEntityApiController::class, 'index']);
    Route::get('/{entitySlug}/{id}', [DynamicEntityApiController::class, 'show'])->whereNumber('id');

    Route::post('/{entitySlug}', [DynamicEntityApiController::class, 'store']);
    Route::put('/{entitySlug}/{id}', [DynamicEntityApiController::class, 'update'])->whereNumber('id');
    Route::delete('/{entitySlug}/{id}', [DynamicEntityApiController::class, 'destroy'])->whereNumber('id');
});
