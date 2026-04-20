<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;

class SyncPayment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-payment';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(\App\Services\UispService $uispService)
    {
        $payments = Payment::where('payment_status', 'PAYMENT_SUCCESS')
            ->where('is_synced_to_uisp', false)
            ->with('invoices')
            ->get();

        foreach ($payments as $payment) {
            $invoicesByClient = $payment->invoices->groupBy('uisp_customer_id');
            $allSuccessful = true;
            $lastUispPaymentId = null;

            foreach ($invoicesByClient as $clientId => $invoices) {
                $invoiceId = null;
                $firstInvoice = $invoices->first();
                if ($firstInvoice) {
                    $uispInv = $uispService->IdentifyUispInvoice($firstInvoice->invoice_no);
                    if ($uispInv && $uispInv->id) {
                        $invoiceId = (int) $uispInv->id;
                    }
                }

                $response = $uispService->syncPaymentToUisp(
                    (int) $clientId,
                    (float) $payment->total_amount,
                    (string) $payment->uisp_method_id,
                    $invoiceId
                );

                if ($response) {
                    $lastUispPaymentId = $response->id;
                    $this->info("Successfully synced payment ID {$payment->id} for client {$clientId} and the payment id is here {$response->id}");
                } else {
                    $allSuccessful = false; 
                    $this->error("Failed to sync payment ID {$payment->id} for client {$clientId}");
                }
            }

            // Only mark as synced if all client groupings within this payment succeeded
            if ($allSuccessful && $lastUispPaymentId !== null) {
                Payment::where("id", $payment->id)->update(['is_synced_to_uisp' => true, 'uisp_payment_id' => $lastUispPaymentId]);
            }
        }
    }
}
