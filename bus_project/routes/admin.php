<?php

use App\Http\Controllers\BusController;
use App\Http\Controllers\VoyageController;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', AdminMiddleware::class])->prefix('admin')->group(function () {
    Route::get('/bus', fn () => redirect()->route('voyages.index'));
    Route::resource('voyages', VoyageController::class)->except('destroy');
    Route::resource('buses', BusController::class)
        ->except(['show', 'destroy'])
        ->names('admin.buses');
});
