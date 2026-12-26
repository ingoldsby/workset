<?php

use App\Http\Controllers\QuickWorkoutController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/quick-workouts', [QuickWorkoutController::class, 'index'])->name('quickWorkouts.index');
    Route::post('/quick-workouts', [QuickWorkoutController::class, 'store'])->name('quickWorkouts.store');
});
