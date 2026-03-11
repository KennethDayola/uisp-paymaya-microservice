<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayMayaWebhookController extends Controller
{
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

        // Atomic dedup — unique constraint handles the race at DB level
        try {
            $webhookRecord = PaymentWebhook::firstOrCreate(
                [
                    'checkout_id' => $checkoutId,
                    'event_type'  => $paymentStatus ?? 'UNKNOWN',
                ],
                [
                    'reference_number' => $referenceNumber,
                    'payload'          => $payload,
                    'headers'          => $request->headers->all(),
                    'status'           => 'RECEIVED',
                ]
            );

            if (!$webhookRecord->wasRecentlyCreated) {
                Log::info('Duplicate webhook ignored', ['checkout_id' => $checkoutId]);
                return response()->json(['received' => true], 200);
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // Concurrent request hit the unique constraint — safe to ignore
            Log::info('Duplicate webhook blocked by DB constraint', [
                'checkout_id' => $checkoutId,
            ]);
            return response()->json(['received' => true], 200);
        }

        Log::info('Webhook record stored', [
            'webhook_id'  => $webhookRecord->id,
            'checkout_id' => $checkoutId,
        ]);

        $payment = Payment::where('maya_checkout_id', $checkoutId)->first();

        return match ($paymentStatus) {
            'PAYMENT_SUCCESS' => $this->handlePaymentSuccess($payload, $webhookRecord, $payment),
            'PAYMENT_FAILED'  => $this->handlePaymentFailed($payload, $webhookRecord, $payment),
            'PAYMENT_EXPIRED' => $this->handlePaymentExpired($payload, $webhookRecord, $payment),
            default           => $this->handleUnknownStatus($payload, $webhookRecord),
        };
    }

    protected function handlePaymentSuccess(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        try {
            if (!$payment) {
                Log::error('Payment row not found for success webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                ]);
                $webhookRecord->markAsFailed('Payment row not found');
                return response()->json(['received' => true], 200);
            }

            DB::transaction(function () use ($payment, $webhookRecord, $payload) {
                // Lock the row so concurrent requests queue up
                $freshPayment = Payment::where('id', $payment->id)
                    ->lockForUpdate()
                    ->first();

                if ($freshPayment->isSuccessful()) {
                    // Already paid — flag this checkout_id for manual void
                    Log::warning('Duplicate payment detected — void required', [
                        'duplicate_checkout_id' => $payload['id'] ?? null,
                        'original_payment_id'   => $freshPayment->id,
                    ]);

                    $webhookRecord->markAsRequiresVoid(
                        // TODO: replace with automatic voidWithMaya($payload['id']) call
                        'Second session paid for already-fulfilled order — manual void required in Maya sandbox dashboard'
                    );
                    return;
                }

                $freshPayment->markAsPaid();
                $webhookRecord->markAsProcessed();

                Log::info('Payment marked as paid via webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                    'payment_id'  => $freshPayment->id,
                    'paid_at'     => $freshPayment->paid_at,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process success webhook', [
                'checkout_id' => $payload['id'] ?? null,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentFailed(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        try {
            if (!$payment) {
                Log::error('Payment row not found for failed webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                ]);
                $webhookRecord->markAsFailed('Payment row not found');
                return response()->json(['received' => true], 200);
            }

            DB::transaction(function () use ($payment, $webhookRecord, $payload) {
                $payment->markAsFailed();
                $webhookRecord->markAsProcessed();

                Log::warning('Payment marked as failed via webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                    'payment_id'  => $payment->id,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process failed webhook', [
                'checkout_id' => $payload['id'] ?? null,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentExpired(
        array $payload,
        PaymentWebhook $webhookRecord,
        ?Payment $payment
    ): JsonResponse {
        try {
            if (!$payment) {
                Log::error('Payment row not found for expired webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                ]);
                $webhookRecord->markAsFailed('Payment row not found');
                return response()->json(['received' => true], 200);
            }

            DB::transaction(function () use ($payment, $webhookRecord, $payload) {
                $payment->markAsExpired();
                $webhookRecord->markAsProcessed();

                Log::warning('Payment marked as expired via webhook', [
                    'checkout_id' => $payload['id'] ?? null,
                    'payment_id'  => $payment->id,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process expired webhook', [
                'checkout_id' => $payload['id'] ?? null,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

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