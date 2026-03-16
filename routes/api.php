<?php

use App\Http\Controllers\UispWebHookController;
use App\Http\Middleware\ValidateUispInvoice;
use App\Mail\PaymentConfirmationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\UispController;
use App\Http\Controllers\PayMayaController;
use App\Http\Controllers\PayMayaWebhookController;
use App\Http\Controllers\InvoiceMailController;


Route::prefix('uisp')->group(function () {
    Route::post('/add-invoice/webhook', [UispWebHookController::class,'handleUispWebHook']);

    Route::get('/invoice/{invoiceNo}', [UispController::class, 'Invoice'])
        ->name('uisp.invoice')
        ->middleware(ValidateUispInvoice::class);

    // manual send email to uisp customer
    Route::post('/invoice/{invoiceNo}/send-mail', action: [InvoiceMailController::class, 'sendInvoiceMail'])
        ->name('uisp.invoice.send-mail');
});




Route::prefix('paymaya')->group(function () {
    Route::post('/webhook', [PayMayaWebhookController::class, 'handleWebhook'])
    ->name('paymaya.webhook');

    Route::get('/checkout/{invoiceNo}', [PayMayaController::class, 'checkout'])
        ->name('checkout');

    Route::get('/payment/success', function (Request $request) {
        $invoiceNo = $request->query('invoiceNo');
        $invoice = null;
        $payment = null;

        if ($invoiceNo) {
            $invoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)
                ->with('payment')
                ->first();

            if ($invoice) {
                $invoice->payment->markAsPaid();
                $payment = $invoice->payment;
            }
        }

        return view('payment-success', compact('invoice', 'payment'));
    })->name('payment.success');

    Route::get('/payment/failed', function (Request $request) {
        $invoiceNo = $request->query('invoiceNo');
        $invoice = null;
        $payment = null;

        if ($invoiceNo) {
            $invoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)
                ->with('payment')
                ->first();

            if ($invoice) {
                $invoice->payment->markAsFailed();
                $payment = $invoice->payment;
            }
        }

        return view('payment-failed', compact('invoice', 'payment'));
    })->name('payment.failed');

    Route::get('/payment/cancelled', function (Request $request) {
        $invoiceNo = $request->query('invoiceNo');
        $invoice = null;
        $payment = null;

        if ($invoiceNo) {
            $invoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)
                ->with('payment')
                ->first();

            $payment = $invoice?->payment;
        }

        return view('payment-cancelled', compact('invoice', 'payment'));
    })->name('payment.cancelled');
});