<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\authController;

//mustapha

//authentication
Route::get("/registration",[authController::class,"registration"]);
Route::get("/login",[authController::class,"login"]);
Route::get("/logout",[authController::class,"logout"]);
Route::get("/admin/dashboard",[authController::class,"admin"]);
