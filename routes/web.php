<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Početna: gost ide na prijavu, prijavljeni na listu tiketa.
// auth middleware sam preusmerava gosta na route('login').
Route::get('/', function () {
    return redirect()->route('tickets.index');
})->middleware('auth')->name('home');

// Posle prijave Breeze vodi na "dashboard"; početna strana portala su "Moji tiketi".
Route::get('/dashboard', function () {
    return redirect()->route('tickets.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('categories', CategoryController::class)->middleware('can:admin');
    Route::resource('locations', LocationController::class)->middleware('can:admin');
    Route::resource('users', UserController::class)->except('show')->middleware('can:admin');
    Route::resource('tickets', TicketController::class);
    Route::get('tickets/{ticket}/attachment', [TicketController::class, 'attachment'])->name('tickets.attachment');
    Route::patch('tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::patch('tickets/{ticket}/claim', [TicketController::class, 'claim'])->name('tickets.claim');
    Route::patch('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->name('tickets.resolve');
    Route::patch('tickets/{ticket}/release', [TicketController::class, 'release'])->name('tickets.release');
    Route::patch('tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::patch('tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->name('tickets.reopen');
    Route::resource('comments', CommentController::class)->only('store', 'destroy');
});

require __DIR__.'/auth.php';
