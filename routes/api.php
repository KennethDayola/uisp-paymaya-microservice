<?php

use App\Http\Middleware\ValidateUispInvoice;
use App\Mail\PaymentConfirmationMail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\UispController;
use App\Http\Controllers\PayMayaController;
use App\Http\Controllers\PayMayaWebhookController;
use App\Http\Controllers\InvoiceMailController;

// PayMaya Webhook - Must be accessible without authentication
Route::post('/paymaya/webhook', [PayMayaWebhookController::class, 'handleWebhook'])
    ->name('paymaya.webhook');

Route::prefix('uisp')->group(function () {
    Route::post('/clients/register', [UispController::class, 'registerClient']);
    Route::get('/invoice/register-and-pay', [UispController::class, 'registerFromInvoice'])
        ->name('uisp.invoice.register-and-pay');

    // working service of uisp implemented v2
    Route::get('/invoice/{invoiceNo}', [UispController::class, 'Invoice'])
    ->name('uisp.invoice')
    ->middleware(ValidateUispInvoice::class);

    // partial fire email endpoint
    Route::post('/invoice/{invoiceNo}/send-mail', [InvoiceMailController::class, 'sendInvoiceMail'])
        ->name('uisp.invoice.send-mail');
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

