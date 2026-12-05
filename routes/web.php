<?php

use App\Http\Controllers\EventListController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('auth')->group(function () {
    // setelah login, "dashboard" langsung mengarah ke peta
    Route::redirect('/dashboard', '/map')->name('dashboard');

    // peta
    Route::get('/map', [MapController::class, 'index'])->name('map');

    // spot
    Route::post('/spots', [MapController::class, 'storeSpot']);
    Route::delete('/spots/{spot}', [MapController::class, 'destroySpot']);

    // event
    Route::get('/events', [EventListController::class, 'index'])->name('events');
    Route::post('/events', [MapController::class, 'store']);
    Route::delete('/events/{runEvent}', [EventListController::class, 'destroy']);
    Route::post('/events/{runEvent}/join', [MapController::class, 'join']);
    Route::delete('/events/{runEvent}/join', [MapController::class, 'leave']);

    // profil dan peringkat
    Route::get('/me', [JourneyController::class, 'index'])->name('journey');
    Route::get('/leaderboard', [JourneyController::class, 'leaderboard'])->name('leaderboard');
});

require __DIR__.'/settings.php';