<?php

namespace App\Http\Controllers;

use App\Services\UispService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

use App\Mail\UispInvoiceMail;
class InvoiceMailController extends Controller
{
    public function __construct(
        private UispService $uispService
    ){}
    public function sendInvoiceMail (Request $request, $invoiceNo): ?JsonResponse {
        
        $verifyInvoice = $this->uispService->IdentifyUispInvoice($invoiceNo);

        $signedUrl = URL::temporarySignedRoute(
          'uisp.invoice',
          now()->addMinutes(10), // 10 minutes duration
          ['invoiceNo' => $verifyInvoice->number]
        );


        $formattedDate = Carbon::parse($verifyInvoice->dueDate)->format('F, d, Y');

        // fire the mail
        Mail::to($request->user_email)->send(new UispInvoiceMail(
            invoiceNumber: $invoiceNo,
            dueDate: $formattedDate,
            totalDue: (float) $verifyInvoice->total,
            items: $verifyInvoice->items,
            payUrl: $signedUrl
        ));

        return response()->json(['message' => "Email successfully sent to {$request->user_email}"], 200);
        
    }
}
