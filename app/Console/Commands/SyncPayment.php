<?php

namespace App\Console\Commands;

use App\Models\Invoice;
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

        if ($payments->isEmpty()) {
            $this->info('No successful unsynced payments found.');
            \Illuminate\Support\Facades\Log::info('No successful unsynced payments found.');
            return;
        }

        foreach ($payments as $payment) {
            if ($payment->invoices->isEmpty()) {
                $this->warn("Payment ID {$payment->id} has no associated invoices. Skipping.");
                \Illuminate\Support\Facades\Log::warning("Payment ID {$payment->id} has no associated invoices. Skipping.");
                continue;
            }

            $invoicesByClient = $payment->invoices->groupBy('uisp_customer_id');
            $allSuccessful = true;

            foreach ($invoicesByClient as $clientId => $invoices) {
                $response = $uispService->syncPaymentToUisp(
                    (int) $clientId,
                    (float) $payment->total_amount
                );

                if ($response) {
                    $this->info("Successfully synced payment ID {$payment->id} for client {$clientId}");
                } else {
                    $allSuccessful = false; 
                    $this->error("Failed to sync payment ID {$payment->id} for client {$clientId}");
                }
            }

            // Only mark as synced if all client groupings within this payment succeeded
            if ($allSuccessful) {
                Payment::where("id", $payment->id)->update(['is_synced_to_uisp' => true]);
            }
        }
    }
}
