<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;

class PaymentReceipt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:payment-receipt';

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
        $payments = Payment::query()
            ->where('payment_status', 'PAYMENT_SUCCESS')
            ->where('is_synced_to_uisp', true)
            ->where('is_receipt_sent', false)
            ->get();

        if ($payments->isEmpty()) {
            $this->info('No successful synced payments pending receipt.');
            \Illuminate\Support\Facades\Log::info('No successful synced payments pending receipt.');
            return;
        }

        foreach ($payments as $payment) {
            if ($payment->is_receipt_sent) {
                $this->info("Receipt already sent for payment {$payment->id}; skipping.");
                \Illuminate\Support\Facades\Log::info("Receipt already sent for payment {$payment->id}; skipping.");
                continue;
            }

            $isReceiptSent = $uispService->uispReceipt(paymentMethodId: $payment->uisp_payment_id);

            if (!$isReceiptSent) {
                $this->error('Receipt are not successfully sent to the uisp customer');
                \Illuminate\Support\Facades\Log::info('Receipt are not successfully sent to the uisp customer');
                continue;
            }

            $payment->update(['is_receipt_sent' => true]);

            $this->info('Receipt Successfully Sent to the customer');
            \Illuminate\Support\Facades\Log::info('Receipt Successfully Sent to the customer');
        }
    }
}
