<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\IngredientController;
use App\Http\Controllers\Api\V1\LoginController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Middleware\RejectWritesWhenReadOnly;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api', RejectWritesWhenReadOnly::class])->group(function () {
    Route::get('/health', HealthController::class);
    Route::apiResource('ingredients', IngredientController::class);
});

// Accesso: fuori dal gruppo di sola lettura, così login e logout funzionano anche con API_READ_ONLY attivo (D-019).
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('/login', LoginController::class)->middleware('throttle:login');
    Route::post('/logout', LogoutController::class);
    Route::get('/user', CurrentUserController::class)->middleware('auth:sanctum');
});
