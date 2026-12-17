<?php

use Illuminate\Support\Facades\Route;


Route::apiResource('tickets', App\Http\Controllers\Api\TicketController::class);
