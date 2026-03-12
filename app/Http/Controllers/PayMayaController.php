<?php

namespace App\Http\Controllers;

use App\Services\PayMayaService;
use App\Services\UispService;
use App\Services\JwtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use illuminate\Contracts\View\View;

class PayMayaController extends Controller
{
    public function __construct(
        protected PayMayaService $payMaya,
        protected UispService $uispService,
        protected JwtService $jwtService,
    ) {}

    // public function startPayment(): RedirectResponse
    // {
    //     $claims = [
    //         'sub' => 'invoice-user',
    //         'invoice_id' => 'INV-2023-007',
    //     ];

    //     $token = $this->jwtService->createToken($claims, 3600);

    //     return redirect()->route('checkout')
    //         ->withCookie(cookie('auth_token', $token, 60));
    // }

    public function checkout(Request $request, string $invoiceNo): View|RedirectResponse
    {
        $invoiceUser = $this->uispService->IdentifyUispInvoice($invoiceNo);
        $clientId    = $invoiceUser?->clientId;
        $user        = $clientId ? $this->uispService->identifyUispUser($clientId) : null;

        if (!$invoiceUser || !$user) {
            return redirect()->route('payment.failed');
        }

        // Check if invoice is overdue
        if ($invoiceUser->dueDate) {
            $dueDate = \Carbon\Carbon::parse($invoiceUser->dueDate);
            if ($dueDate->isPast()) {
                return view('payment-overdue', [
                    'invoiceNo' => $invoiceUser->number,
                    'dueDate' => $invoiceUser->dueDate,
                ]);
            }
        }

        // Check if invoice is already paid
        $existingInvoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)->first();
        if ($existingInvoice) {
            $payment = $existingInvoice->payment;
            if ($payment && $payment->isSuccessful()) {
                return view('payment-already-paid', [
                    'invoice' => $existingInvoice,
                    'payment' => $payment,
                ]);
            }
        }

        $items = collect($invoiceUser->items ?? [])->map(fn($item) => [
            'name'        => $item['label']    ?? 'Service Fee',
            'quantity'    => $item['quantity'] ?? 1,
            'code'        => $invoiceNo,
            'description' => $item['label']    ?? 'Service Fee',
            'amount'      => ['value' => $item['price'] ?? 0],
            'totalAmount' => ['value' => $item['total'] ?? 0],
        ])->values()->all();

        $data = [
            'totalAmount' => [
                'value'    => $invoiceUser->amountToPay,
                'currency' => 'PHP',
                'details'  => [
                    'subtotal'      => $invoiceUser->amountToPay,
                    'discount'      => 0,
                    'tax'           => 0,
                    'shippingFee'   => 0,
                    'serviceCharge' => 0,
                ],
            ],
            'items'                  => $items,
           'redirectUrl' => [
            'success' => route('payment.success')   . '?invoiceNo=' . $invoiceNo,
            'failure' => route('payment.failed')    . '?invoiceNo=' . $invoiceNo,
            'cancel'  => route('payment.cancelled') . '?invoiceNo=' . $invoiceNo,
        ],
            'requestReferenceNumber' => $invoiceNo,
        ];

        $response = $this->payMaya->createCheckout($data);

        if (isset($response['redirectUrl'])) {
            // Update placeholder maya_checkout_id with real one
            $localInvoice = \App\Models\Invoice::where('invoice_no', $invoiceNo)->first();
            if ($localInvoice) {
                $localInvoice->payment->update([
                    'maya_checkout_id' => $response['checkoutId'],
                    'payment_status'   => 'PENDING_PAYMENT',
                ]);
            }

            return redirect($response['redirectUrl']);
        }

        return redirect()->route('payment.failed')
            ->with('error', 'Payment failed to initialize. ' . json_encode($response));
    }
}