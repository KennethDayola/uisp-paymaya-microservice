<?php

use App\Http\Controllers\UispWebHookController;
use App\Http\Middleware\ValidateUispInvoice;
use App\Http\Middleware\ValidateUispInvoicePublic;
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

    Route::get('/public/invoice/{invoiceNo}', [UispController::class, 'Invoice'])
        ->name('uisp.public.invoice')
        ->middleware([
            'throttle:' . config('services.uisp.public_invoice_pay_throttle', '30,1'),
            ValidateUispInvoicePublic::class,
        ]);

    // manual send email to uisp customer
    Route::post('/invoice/{invoiceNo}/send-mail', action: [InvoiceMailController::class, 'sendInvoiceMail'])
        ->name('uisp.invoice.send-mail');
});


Route::prefix('paymaya')->group(function () {
    Route::post('/webhook', [PayMayaWebhookController::class, 'handleWebhook'])
        ->name('paymaya.webhook');

    Route::get('/checkout/{invoiceNo}', [PayMayaController::class, 'checkout'])
        ->name('checkout');

    Route::get('/payment/result', function (Request $request) {
        $invoiceNo = $request->query('invoiceNo');
        $invoice = null;
        $payment = null;

        if ($invoiceNo) {
            $invoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)
                ->with('payment')
                ->first();

            $payment = $invoice?->payment;
        }

        return view('payment-status', compact('invoice', 'payment'));
    })->name('payment.result');

    Route::get('/payment/status', function (Request $request) {
        $invoiceNo = $request->query('invoiceNo');

        if (!$invoiceNo) {
            return response()->json(['error' => 'Missing invoiceNo'], 400);
        }

        $invoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)
            ->with('payment')
            ->first();

        if (!$invoice || !$invoice->payment) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }

        return response()->json([
            'status'           => $invoice->payment->payment_status,
            'paid_at'          => $invoice->payment->paid_at?->format('d M Y'),
            'total_amount'     => number_format($invoice->payment->total_amount ?? 0, 2),
            'maya_checkout_id' => $invoice->payment->maya_checkout_id,
            'invoice_no'       => $invoice->invoice_no,
        ]);
    })->name('payment.status');
});