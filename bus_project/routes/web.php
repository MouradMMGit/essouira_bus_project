<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\homeController;

Route::get("/",[homeController::class,"index"]);

require __DIR__ ."/auth.php";
require __DIR__ ."/order.php";
require __DIR__ ."/payment.php";
