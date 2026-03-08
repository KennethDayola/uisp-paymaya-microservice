<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PayMayaWebhookController extends Controller
{
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        // From the docs, the correct field is 'paymentStatus', not 'status'
        // 'status' is the checkout session status (COMPLETED, EXPIRED, etc.)
        // 'paymentStatus' is what we want (PAYMENT_SUCCESS, PAYMENT_FAILED, etc.)
        $paymentStatus = $payload['paymentStatus'] ?? null;

        // From the docs, the payment ID is just 'id', not 'checkoutId'
        $paymentId = $payload['id'] ?? null;
        $referenceNumber = $payload['requestReferenceNumber'] ?? null;

        Log::info('PayMaya Webhook Received', [
            'id'              => $paymentId,
            'paymentStatus'   => $paymentStatus,
            'referenceNumber' => $referenceNumber,
        ]);

        // Deduplication — Maya retries up to 4 times, don't process twice
        $alreadyProcessed = PaymentWebhook::where('checkout_id', $paymentId)
            ->where('event_type', $paymentStatus)
            ->where('status', 'PROCESSED')
            ->exists();

        if ($alreadyProcessed) {
            Log::info('Duplicate webhook ignored', ['id' => $paymentId]);
            return response()->json(['received' => true], 200);
        }

        // Store webhook for audit trail
        $webhookRecord = PaymentWebhook::create([
            'event_type'       => $paymentStatus ?? 'UNKNOWN',
            'checkout_id'      => $paymentId,
            'reference_number' => $referenceNumber,
            'payload'          => $payload,
            'headers'          => $request->headers->all(),
            'status'           => 'RECEIVED',
        ]);

        // Verify payment independently with Maya GET API
        // Don't trust the webhook payload alone — verify it
        if ($paymentId) {
            $verified = $this->verifyWithMaya($paymentId);
            if ($verified) {
                // Use the verified status from Maya, not the webhook payload
                $paymentStatus = $verified['paymentStatus'] ?? $paymentStatus;
            }
        }

        return match ($paymentStatus) {
            'PAYMENT_SUCCESS' => $this->handlePaymentSuccess($payload, $webhookRecord),
            'PAYMENT_FAILED'  => $this->handlePaymentFailed($payload, $webhookRecord),
            'PAYMENT_EXPIRED' => $this->handlePaymentExpired($payload, $webhookRecord),
            // Always return 200 even for unknowns — otherwise Maya retries endlessly
            default           => $this->handleUnknownStatus($payload, $webhookRecord),
        };
    }

    protected function verifyWithMaya(string $paymentId): ?array
    {
        try {
            $response = Http::withBasicAuth(config('services.maya.secret_key'), '')
                ->get("https://pg.paymaya.com/payments/v1/payment/{$paymentId}");

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::warning('Maya verification failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    protected function handlePaymentSuccess(array $payload, PaymentWebhook $webhookRecord): JsonResponse
    {
        Log::info('Payment Success', ['id' => $payload['id'] ?? null]);

        $payment = Payment::where('maya_checkout_id', $payload['id'] ?? null)->first();

        if (!$payment) {
            Log::error('Payment record not found', ['id' => $payload['id'] ?? null]);
            $webhookRecord->markAsFailed('Payment record not found');
            return response()->json(['received' => true], 200); // still 200!
        }

        $payment->markAsPaid();
        $webhookRecord->markAsProcessed();

        // TODO: Update invoice status in UISP
        // TODO: Send confirmation email

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentFailed(array $payload, PaymentWebhook $webhookRecord): JsonResponse
    {
        Log::warning('Payment Failed', [
            'id'           => $payload['id'] ?? null,
            'errorCode'    => $payload['errorCode'] ?? null,    // Maya sends this
            'errorMessage' => $payload['errorMessage'] ?? null, // Maya sends this
        ]);

        $payment = Payment::where('maya_checkout_id', $payload['id'] ?? null)->first();

        if ($payment) {
            $payment->markAsFailed();
        }

        $webhookRecord->markAsProcessed();

        return response()->json(['received' => true], 200);
    }

    protected function handlePaymentExpired(array $payload, PaymentWebhook $webhookRecord): JsonResponse
    {
        Log::warning('Payment Expired', ['id' => $payload['id'] ?? null]);

        $payment = Payment::where('maya_checkout_id', $payload['id'] ?? null)->first();

        if ($payment) {
            $payment->markAsExpired();
        }

        $webhookRecord->markAsProcessed();

        return response()->json(['received' => true], 200);
    }

    protected function handleUnknownStatus(array $payload, PaymentWebhook $webhookRecord): JsonResponse
    {
        Log::warning('Unknown Payment Status', ['payload' => $payload]);
        $webhookRecord->markAsIgnored('Unknown webhook status');

        // Always 200 — never return 4xx/5xx or Maya will retry
        return response()->json(['received' => true], 200);
    }
}