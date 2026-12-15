<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\homeController;

Route::middleware(["auth","verified"])->get("/",[homeController::class,"index"]);

require __DIR__ ."/order.php";
require __DIR__ ."/payment.php";
