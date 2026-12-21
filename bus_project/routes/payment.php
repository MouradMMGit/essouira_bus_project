<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

$paymentMiddleware = app()->environment(['local', 'testing'])
    ? ['auth']
    : ['auth', 'verified'];

Route::middleware($paymentMiddleware)->group(function () {
    Route::post('/reservations/{reservation}/payment', [PaymentController::class, 'checkout'])
        ->name('payment.checkout');
    Route::get('/payment', [PaymentController::class, 'index'])->name('payment.index');
    Route::post('/payment', [PaymentController::class, 'pay'])->name('payment.pay');
    Route::get('/payment/admin', [PaymentController::class, 'admin'])->name('payment.admin');
    Route::post('/payment/admin/link', [PaymentController::class, 'link'])->name('payment.link');
});

Route::post('/payment/nfc', [PaymentController::class, 'scan'])
    ->withoutMiddleware('web')->middleware('throttle:60,1')->name('payment.scan');
