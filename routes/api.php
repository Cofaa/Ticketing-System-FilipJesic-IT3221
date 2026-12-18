<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    // Javna ruta; throttle ograničava pokušaje (6 u minuti) protiv pogađanja lozinke.
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login');

    // Sve ostalo traži važeći token: Authorization: Bearer <token>.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::apiResource('tickets', TicketController::class);
    });
});
