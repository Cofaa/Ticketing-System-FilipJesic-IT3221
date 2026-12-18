<?php

use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::apiResource('tickets', App\Http\Controllers\Api\TicketController::class);
});
