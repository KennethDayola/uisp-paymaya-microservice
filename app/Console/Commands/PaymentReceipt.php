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
        $payments = Payment::where('payment_status', 'PAYMENT_SUCCESS')->where('is_synced_to_uisp', true)->get();

        if ($payments->isEmpty()) {
            $this->info('No successful unsynced payments found.');
            \Illuminate\Support\Facades\Log::info('No successful unsynced payments found.');
            return;
        }

        foreach ($payments as $payment) {
            $isReceiptSent = $uispService->uispReceipt(
                paymentMethodId: $payment->uisp_payment_id
            );

            if ($payment->is_receipt_sent) {
                $this->info("Receipt is already sent once {$payment->id} the receipt status is {$payment->is_receipt_sent}");
                \Illuminate\Support\Facades\Log::info("Receipt is already sent once {$payment->id} the receipt status is {$payment->is_receipt_sent}");
                continue;
            }

            if (!$isReceiptSent) {
                $this->error('Receipt are not successfully sent to the uisp customer');
                \Illuminate\Support\Facades\Log::info('Receipt are not successfully sent to the uisp customer');
            }

            Payment::where('id', $payment->id)->update(["is_receipt_sent" => true]);

            $this->info('Receipt Successfully Sent to the customer');
            \Illuminate\Support\Facades\Log::info('Receipt Successfully Sent to the customer');
            return;

        }
    }
}
