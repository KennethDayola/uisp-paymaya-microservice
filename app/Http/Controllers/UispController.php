<?php

namespace App\Http\Controllers;

use App\Services\UispService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UispController extends Controller
{
    public function __construct(
        protected UispService $uispService,
    ) {
    }

    public function Invoice(Request $request, string $invoiceNo): View|RedirectResponse
    {   
        if (!$request->attributes->has('uisp_user') || !$request->attributes->has('invoice')) {
            abort(404, 'User or Invoice not found');
        }

        $invoice = $request->attributes->get('invoice');
        $user    = $request->attributes->get('uisp_user');

        // Check if invoice is overdue
        if ($invoice->dueDate) {
            $dueDate = \Carbon\Carbon::parse($invoice->dueDate);
            if ($dueDate->isPast()) {
                return view('payment-overdue', [
                    'invoiceNo' => $invoice->number,
                    'dueDate' => $invoice->dueDate,
                ]);
            }
        }

        // Save to DB if not already saved
        $existingInvoice = \App\Models\Invoice::where('invoice_no', $invoice->number)->first();

        if (!$existingInvoice) {
            $payment = \App\Models\Payment::create([
                'payment_status'   => 'UNPAID',
                'total_amount'     => $invoice->amountToPay,
                'maya_checkout_id' => 'PENDING_' . $invoice->number,
            ]);

            $existingInvoice = \App\Models\Invoice::create([
                'invoice_no'       => $invoice->number,
                'uisp_customer_id' => $user->id,
                'payment_id'       => $payment->id,
            ]);
        }

        // Check if invoice is already paid
        $payment = $existingInvoice->payment;
        if ($payment && $payment->isSuccessful()) {
            return view('payment-already-paid', [
                'invoice' => $existingInvoice,
                'payment' => $payment,
            ]);
        }

        return view('payment', compact('user', 'invoice'));
    }
}
