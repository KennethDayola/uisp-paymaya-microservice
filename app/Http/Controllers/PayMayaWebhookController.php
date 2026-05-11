<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\UispService;

class PayMayaWebhookController extends Controller
{
    protected bool $restrictIps = false; // 🔴 set to true in production

    protected array $sandboxIps    = ['13.229.160.234', '3.1.199.75'];
    protected array $productionIps = ['18.138.50.235', '3.1.207.200'];

    public function handleWebhook(Request $request): JsonResponse
    {
        if ($this->restrictIps && $this->isUnauthorizedIp($request->ip())) {
            Log::warning('Maya webhook blocked — unauthorized IP', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload       = $request->all();
        $checkoutId    = $payload['id'] ?? null;
        $paymentStatus = $payload['status'] ?? null;
        $reference     = $payload['requestReferenceNumber'] ?? null;

        Log::info('PayMaya webhook received', [
            'checkout_id' => $checkoutId,
            'status'      => $paymentStatus,
            'reference'   => $reference,
        ]);

        $webhookRecord = $this->deduplicateWebhook($checkoutId, $paymentStatus, $payload, $request);

        if ($webhookRecord === null) {
            return response()->json(['received' => true], 200);
        }

        $payment = $this->findPayment($checkoutId, $paymentStatus, $webhookRecord);

        if ($payment === null) {
            return response()->json(['received' => true], 200);
        }

        Log::info('Webhook record stored', [
            'webhook_id'  => $webhookRecord->id,
            'checkout_id' => $checkoutId,
        ]);

        return match ($paymentStatus) {
            'PAYMENT_SUCCESS' => $this->handlePaymentSuccess($checkoutId, $webhookRecord, $payment),
            'PAYMENT_FAILED'  => $this->handlePaymentFailed($checkoutId, $webhookRecord, $payment),
            'PAYMENT_EXPIRED' => $this->handlePaymentExpired($checkoutId, $webhookRecord, $payment),
            default           => $this->handleUnknownStatus($checkoutId, $payload, $webhookRecord),
        };
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    private function isUnauthorizedIp(string $ip): bool
    {
        $allowedIps = app()->environment('production')
            ? $this->productionIps
            : $this->sandboxIps;

        return !in_array($ip, $allowedIps);
    }

    private function deduplicateWebhook(
    ?string $checkoutId,
    ?string $paymentStatus,
    array $payload,
    Request $request
): ?PaymentWebhook {
    try {
        $webhookRecord = PaymentWebhook::firstOrCreate(
            [
                'checkout_id' => $checkoutId,
                'event_type'  => $paymentStatus ?? 'UNKNOWN',
            ],
            [
                'reference_number' => $payload['requestReferenceNumber'] ?? null,
                'payload'          => $payload,
                'headers'          => $request->headers->all(),
                'status'           => 'RECEIVED',
            ]
        );

        if (!$webhookRecord->wasRecentlyCreated) {
            if ($webhookRecord->status === 'PROCESSED') {
                Log::info('Duplicate webhook ignored — already processed', ['checkout_id' => $checkoutId]);
                return null;
            }

            Log::info('Retrying failed/unprocessed webhook', [
                'checkout_id' => $checkoutId,
                'status'      => $webhookRecord->status,
            ]);
        }

        return $webhookRecord;

    } catch (\Illuminate\Database\QueryException $e) {
        Log::info('Duplicate webhook blocked by DB constraint', ['checkout_id' => $checkoutId]);
        return null;
    }
}

    private function findPayment(
        ?string $checkoutId,
        ?string $paymentStatus,
        PaymentWebhook $webhookRecord
    ): ?Payment {
        try {
            return Payment::where('maya_checkout_id', $checkoutId)->firstOrFail();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Payment row not found for webhook', [
                'checkout_id' => $checkoutId,
                'status'      => $paymentStatus,
            ]);
            $webhookRecord->markAsFailed('Payment row not found');
            return null;
        }
    }

    // ─── Status Handlers ─────────────────────────────────────────────────────

    private function handlePaymentSuccess(
        ?string $checkoutId,
        PaymentWebhook $webhookRecord,
        Payment $payment
    ): JsonResponse {
        $paymentId = $payment->id;
        try {
            DB::transaction(function () use ($checkoutId, $payment, $webhookRecord) {
                $freshPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

                if ($freshPayment->isSuccessful()) {
                    Log::warning('Duplicate payment detected — void required', [
                        'checkout_id' => $checkoutId,
                        'payment_id'  => $freshPayment->id,
                    ]);
                    $webhookRecord->markAsRequiresVoid(
                        'Second session paid for already-fulfilled order — manual void required in Maya sandbox dashboard'
                    );
                    return;
                }

                $freshPayment->markAsPaid();
                $webhookRecord->markAsProcessed();

                Log::info('Payment marked as paid via webhook', [
                    'checkout_id' => $checkoutId,
                    'payment_id'  => $freshPayment->id,
                    'paid_at'     => $freshPayment->paid_at,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process success webhook', [
                'checkout_id' => $checkoutId,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

        try {
            $freshPayment = Payment::with('invoices')->find($paymentId);

            if ($freshPayment && $freshPayment->isSuccessful() && !$freshPayment->is_receipt_sent) {
                $uispService = app(UispService::class);
                $sent = $uispService->syncPaymentAndSendReceipt($freshPayment);

                Log::info('Attempted immediate UISP receipt after webhook', [
                    'payment_id' => $freshPayment->id,
                    'sent'       => $sent,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Immediate UISP receipt attempt failed (will rely on scheduler fallback)', [
                'payment_id' => $paymentId,
                'error'      => $e->getMessage(),
            ]);
        }

        return response()->json(['received' => true], 200);
    }

    private function handlePaymentFailed(
        ?string $checkoutId,
        PaymentWebhook $webhookRecord,
        Payment $payment
    ): JsonResponse {
        try {
            DB::transaction(function () use ($checkoutId, $payment, $webhookRecord) {
                $freshPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

                $freshPayment->markAsFailed();
                $webhookRecord->markAsProcessed();

                Log::warning('Payment marked as failed via webhook', [
                    'checkout_id' => $checkoutId,
                    'payment_id'  => $freshPayment->id,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process failed webhook', [
                'checkout_id' => $checkoutId,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

        return response()->json(['received' => true], 200);
    }

    private function handlePaymentExpired(
        ?string $checkoutId,
        PaymentWebhook $webhookRecord,
        Payment $payment
    ): JsonResponse {
        try {
            DB::transaction(function () use ($checkoutId, $payment, $webhookRecord) {
                $freshPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

                $freshPayment->markAsExpired();
                $webhookRecord->markAsProcessed();

                Log::warning('Payment marked as expired via webhook', [
                    'checkout_id' => $checkoutId,
                    'payment_id'  => $freshPayment->id,
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Failed to process expired webhook', [
                'checkout_id' => $checkoutId,
                'error'       => $e->getMessage(),
            ]);
            $webhookRecord->markAsFailed($e->getMessage());
        }

        return response()->json(['received' => true], 200);
    }

    private function handleUnknownStatus(
        ?string $checkoutId,
        array $payload,
        PaymentWebhook $webhookRecord
    ): JsonResponse {
        Log::warning('Unknown webhook status received', [
            'checkout_id' => $checkoutId,
            'payload'     => $payload,
        ]);
        $webhookRecord->markAsIgnored('Unknown webhook status');

        return response()->json(['received' => true], 200);
    }
}