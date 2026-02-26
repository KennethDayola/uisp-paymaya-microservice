<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\UispController;
use App\Http\Controllers\PayMayaController;
use App\Mail\PaymentConfirmationMail;

Route::prefix('uisp')->group(function () {
    Route::post('/clients/register', [UispController::class, 'registerClient']);
    Route::get('/invoice/register-and-pay', [UispController::class, 'registerFromInvoice'])
        ->name('uisp.invoice.register-and-pay');
});

Route::prefix('paymaya')->group(function () {

    Route::get('/payment', function () {
        return view('payment');
    })->middleware('jwt')->name('paymaya.payment');

    Route::get('/start', [PayMayaController::class, 'startPayment'])
        ->name('payment.start');

    Route::get('/checkout', [PayMayaController::class, 'checkout'])
        ->name('checkout');

    Route::get('/payment/success', function () { 
        Mail::to(config('mail.from.address'))->send(new PaymentConfirmationMail());
        return view('payment-success');
    })->name('payment.success');
    Route::get('/payment/failed', fn() => view('payment-failed'))->name('payment.failed');
    Route::get('/payment/cancelled', fn() => view('payment-cancelled'))->name('payment.cancelled');
});

