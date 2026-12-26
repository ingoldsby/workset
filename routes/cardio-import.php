<?php

use App\Http\Controllers\CardioImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/cardio-import', [CardioImportController::class, 'create'])->name('cardioImport.create');
    Route::post('/cardio-import', [CardioImportController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('cardioImport.store');
});
