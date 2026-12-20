<?php

use Illuminate\Support\Facades\Route;

// Fortify handles login and registration; this is its authenticated home path.
Route::get('/home', fn () => redirect()->route('home'))
    ->middleware('auth')
    ->name('auth.home');
