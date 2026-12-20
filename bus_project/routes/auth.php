<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/home', function () {
    if (Auth::user()?->role === 'admin') {
        return redirect()->route('voyages.index');
    }

    return redirect()->route('home');
})->middleware('auth');
