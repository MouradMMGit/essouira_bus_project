<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VoyageController;
use App\Http\Controllers\homeController;
use App\Http\Middleware\admin;

Route::get("/",[homeController::class,"index"]);
Route::get('/voyages', [homeController::class, 'voyagesDisponibles'])->name('voyages.disponibles');
Route::get('/bus', fn () => redirect()->route('voyages.disponibles', request()->query()));

// Fortify renvoie ici après la connexion ou l'inscription.
Route::get('/home', function () {
    if (auth()->user()->role === 'admin') {
        return redirect()->route('voyages.index');
    }

    return redirect('/');
})->middleware('auth');

Route::middleware(['auth', admin::class])->prefix('admin')->group(function () {
    Route::get('/bus', fn () => redirect()->route('voyages.index'));
    Route::resource('voyages', VoyageController::class)->except('destroy');
});

require __DIR__ ."/order.php";
require __DIR__ ."/payment.php";
