<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PayMayaWebhookController extends Controller
{
    protected bool $verifyWebhook = false;
    
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload         = $request->all();
        $paymentStatus   = $payload['paymentStatus'] ?? null;
        $checkoutId      = $payload['id'] ?? null;
        $referenceNumber = $payload['requestReferenceNumber'] ?? null;

        Log::info('PayMaya Webhook Received', [
            'checkout_id'   => $checkoutId,
            'paymentStatus' => $paymentStatus,
            'reference'     => $referenceNumber,
        ]);

        // Deduplication
        $alreadyProcessed = PaymentWebhook::where('checkout_id', $checkoutId)
            ->where('event_type', $paymentStatus)
            ->where('status', 'PROCESSED')
            ->exists();

        if ($alreadyProcessed) {
            Log::info('Duplicate webhook ignored', ['checkout_id' => $checkoutId]);
            return response()->json(['received' => true], 200);
        }

        $payment = Payment::where('maya_checkout_id', $checkoutId)->first();

        $webhookRecord = PaymentWebhook::create([
            'event_type'       => $paymentStatus ?? 'UNKNOWN',
            'checkout_id'      => $checkoutId,
            'reference_number' => $referenceNumber,
            'payload'          => $payload,
            'headers'          => $request->headers->all(),
            'status'           => 'RECEIVED',
        ]);

        Log::info('Webhook record stored', [
            'webhook_id'  => $webhookRecord->id,
            'checkout_id' => $checkoutId,
        ]);

        // Verify with Maya independently
        if ($checkoutId && $this->verifyWebhook) {
            $verified = $this->verifyWithMaya($checkoutId);
            if ($verified) {
                $paymentStatus = $verified['paymentStatus'] ?? $paymentStatus;
                Log::info('Maya verification result', [
                    'checkout_id'     => $checkoutId,
                    'verified_status' => $paymentStatus,
                ]);
            }
        }

        return match ($paymentStatus) {
            'PAYMENT_SUCCESS' => $this->handlePaymentSuccess($payload, $webhookRecord, $payment),
            'PAYMENT_FAILED'  => $this->handlePaymentFailed($payload, $webhookRecord, $payment),
            'PAYMENT_EXPIRED' => $this->handlePaymentExpired($payload, $webhookRecord, $payment),
            default           => $this->handleUnknownStatus($payload, $webhookRecord),
        };
    }


    protected function verifyWithMaya(string $checkoutId): ?array
    {
        try {
            $response = Http::withBasicAuth(config('services.maya.secret_key'), '')
                ->get("https://pg.paymaya.com/checkout/v1/checkouts/{$checkoutId}");

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::warning('Maya verification failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    protected function handlePaymentSuccess(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        if (!$payment) {
            Log::error('Payment row not found for success webhook', [
                'checkout_id' => $payload['id'] ?? null,
            ]);
            $webhookRecord->markAsFailed('Payment row not found');
            return response()->json(['received' => true], 200);
        }

        // Update payment status to PAYMENT_SUCCESS + set paid_at
        $payment->markAsPaid();

        $webhookRecord->markAsProcessed();

        Log::info('Payment marked as paid via webhook', [
            'checkout_id' => $payload['id'] ?? null,
            'payment_id'  => $payment->id,
            'paid_at'     => $payment->paid_at,
        ]);

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentFailed(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        if ($payment) {
            $payment->markAsFailed();
            Log::warning('Payment marked as failed via webhook', [
                'checkout_id' => $payload['id'] ?? null,
                'payment_id'  => $payment->id,
            ]);
        } else {
            Log::error('Payment row not found for failed webhook', [
                'checkout_id' => $payload['id'] ?? null,
            ]);
        }

        $webhookRecord->markAsProcessed();

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentExpired(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        if ($payment) {
            $payment->markAsExpired();
            Log::warning('Payment marked as expired via webhook', [
                'checkout_id' => $payload['id'] ?? null,
                'payment_id'  => $payment->id,
            ]);
        } else {
            Log::error('Payment row not found for expired webhook', [
                'checkout_id' => $payload['id'] ?? null,
            ]);
        }

        $webhookRecord->markAsProcessed();

        return response()->json(['received' => true], 200);
    }

    protected function handleUnknownStatus(
        array $payload,
        PaymentWebhook $webhookRecord
    ): JsonResponse {
        Log::warning('Unknown webhook status received', [
            'payload'     => $payload,
            'checkout_id' => $payload['id'] ?? null,
        ]);
        $webhookRecord->markAsIgnored('Unknown webhook status');

        return response()->json(['received' => true], 200);
    }
}