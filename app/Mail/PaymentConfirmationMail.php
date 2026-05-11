<?php

namespace App\Models;

use App\Mail\PaymentConfirmationMail;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mail;
class Payment extends Model
{
    protected $fillable = [
        'payment_method',
        'payment_status',
        'total_amount',
        'paid_at',
        'maya_checkout_id',
        'is_synced_to_uisp',
        'is_receipt_sent',
        'uisp_method_id',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_at'      => 'datetime',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function markAsPaid(): void
    {
        $updated = Payment::where('id', $this->id)
            ->where('payment_status', '!=', 'PAYMENT_SUCCESS')
            ->update([
                'payment_status' => 'PAYMENT_SUCCESS',
                'paid_at'        => now(),
            ]);

        if ($updated) {
            $this->refresh();
            try {
                $uispService = app(\App\Services\UispService::class);
                $uispMethod = $uispService->createUispPaymentMethod($this->payment_method);
                
                if ($uispMethod && $uispMethod->getId()) {
                    $this->update(['uisp_method_id' => $uispMethod->getId()]);
                }

                $getInvoice = Invoice::where('payment_id', $this->id)->first();

                if (!$getInvoice) {
                    \Illuminate\Support\Facades\Log::info("The invoice for payment ID {$this->id} and cannot be found.");
                    return;
                }


                $uispClient = $uispService->identifyUispUser($getInvoice->uisp_customer_id);

                if (!$uispClient) {
                \Illuminate\Support\Facades\Log::info('Failed to get uisp customer api info '. $uispClient);
                return;
                }

            
                Mail::to($uispClient->email)->send(new PaymentConfirmationMail(
                    invoiceNumber: $getInvoice->invoice_no,
                    totalInvoicePaid: (float) $this->total_amount,
                    mayaReferenceNumber: $this->maya_checkout_id,
                ));
            } catch (Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to sync payment method to UISP in markAsPaid. ID: {$this->id}. Error: " . $e->getMessage());
            }
        }
    }

    public function markAsFailed(): void
    {
        $this->update(['payment_status' => 'PAYMENT_FAILED']);
    }

    public function markAsExpired(): void
    {
        $this->update(['payment_status' => 'PAYMENT_EXPIRED']);
    }

    public function isSuccessful(): bool
    {
        return $this->payment_status === 'PAYMENT_SUCCESS';
    }

    public function isPending(): bool
    {
        return $this->payment_status === 'PENDING_PAYMENT';
    }
}