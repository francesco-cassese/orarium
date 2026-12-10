<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\IngredientController;
use App\Http\Middleware\RejectWritesWhenReadOnly;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api', RejectWritesWhenReadOnly::class])->group(function () {
    Route::get('/health', HealthController::class);
    Route::apiResource('ingredients', IngredientController::class);
});
