<?php

namespace App\Http\Controllers;

use App\DTOs\UispClientWebHookDto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UispWebHookController extends Controller
{
    public function handleUispWebHook(Request $request) {
        $data = $request->json()->all();

        $ticketData = UispClientWebHookDto::fromArray( $data );

        $uispService = app(\App\Services\UispService::class);

        $is_invoice_sent = $uispService->uispSendInvoiceMail( $ticketData->getClientId(), $ticketData->getInvoiceNumber() );

        if (!$is_invoice_sent) {
            return \Illuminate\Support\Facades\Log::error("invoice failed to sent, client id {$ticketData->getClientId()} invoice number {$ticketData->getInvoiceNumber()}");
        }
        return \Illuminate\Support\Facades\Log::info("Invoice successfully sent to client id {$ticketData->getClientId()} & invoice no. {$ticketData->getInvoiceNumber()}");
        
    }
}
