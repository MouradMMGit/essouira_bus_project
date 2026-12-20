<?php

use App\Http\Controllers\homeController;
use App\Http\Controllers\VoyageOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/voyages', [homeController::class, 'voyagesDisponibles'])->name('voyages.disponibles');
Route::get('/bus', fn () => redirect()->route('voyages.disponibles', request()->query()));
Route::get('/bus/{voyage}', [VoyageOrderController::class, 'show'])->name('buses.show');
Route::get('/bus/{voyage}/reserve', [VoyageOrderController::class, 'create'])
    ->middleware('auth')
    ->name('orders.create');
Route::post('/bus/{voyage}/reservations', [VoyageOrderController::class, 'store'])
    ->middleware('auth')
    ->name('orders.store');
Route::get('/reservations/{reservation}', [VoyageOrderController::class, 'reservation'])
    ->middleware('auth')
    ->name('reservations.show');
Route::delete('/reservations/{reservation}', [VoyageOrderController::class, 'cancel'])
    ->middleware('auth')
    ->name('reservations.cancel');
