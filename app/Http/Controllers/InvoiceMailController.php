<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

use App\Mail\UispInvoiceMail;
class InvoiceMailController extends Controller
{
    public function sendInvoiceMail (Request $request, $invoiceNo) {
        $signedUrl = URL::temporarySignedRoute(
          'uisp.invoice',
          now()->addMinutes(10), // 10 minutes duration
          ['invoiceNo' => $invoiceNo]

        );

        $dueDateRaw = '2026-02-13T15:09:00+0800';
        $formattedDate = Carbon::parse($dueDateRaw)->format('F, d, Y');

        // fire the mail
        Mail::to($request->user_email)->send(new UispInvoiceMail(
            invoiceNumber: $invoiceNo,
            dueDate: $formattedDate,
            totalDue: 100,
            items: [
                
            ],
            payUrl: $signedUrl
        ));
    }
}
