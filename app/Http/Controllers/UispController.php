<?php

namespace App\Http\Controllers;

use App\Services\UispService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\JwtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UispController extends Controller
{
    public function __construct(
        protected UispService $uispService,
        protected JwtService $jwtService,
    ) {
    }

    // # Close function
    public function registerClient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email'],
            'firstName' => ['nullable', 'string'],
            'lastName' => ['nullable', 'string'],
            'clientType' => ['nullable', 'integer'],
            'countryId' => ['nullable', 'integer'],
            'organizationId' => ['nullable', 'integer'],
        ]);

        $defaults = [
            'email' => 'dyfordbonghanoy@gmail.com',
            'firstName' => 'Cris Dyford',
            'lastName' => 'Bonghanoy',
            'clientType' => 1,
            'countryId' => 249,
            'organizationId' => null,
        ];

        $data = array_merge($defaults, $validated);

        $response = $this->uispService->registerClient(
            $data['email'],
            $data['firstName'],
            $data['lastName'],
            $data['clientType'],
            $data['countryId'],
            $data['organizationId'],
        );

        $body = $response->json();

        $token = null;
        if ($response->successful()) {
            // Use UISP client ID as the JWT subject/identifier
            $clientId = $body['id'] ?? ($body['data']['id'] ?? null);

            if ($clientId !== null) {
                $token = $this->jwtService->createToken([
                    'sub' => $clientId,
                    'uisp_client_id' => $clientId,
                ], 3600);
            }
        }

        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'data' => $body,
            'token' => $token,
        ], $response->status());
    }

    public function registerFromInvoice(Request $request): RedirectResponse
    {
        $defaults = [
            'email' => 'dyfordbonghanoy@gmail.com',
            'firstName' => 'Cris Dyford',
            'lastName' => 'Bonghanoy',
            'clientType' => 1,
            'countryId' => 249,
            'organizationId' => null,
        ];

        $data = $defaults;

        $response = $this->uispService->registerClient(
            $data['email'],
            $data['firstName'],
            $data['lastName'],
            $data['clientType'],
            $data['countryId'],
            $data['organizationId'],
        );

        if (! $response->successful()) {
            return redirect()->route('payment.failed');
        }

        $body = $response->json();
        $clientId = $body['id'] ?? ($body['data']['id'] ?? null);

        if ($clientId === null) {
            return redirect()->route('payment.failed');
        }

        $token = $this->jwtService->createToken([
            'sub' => $clientId,
            'uisp_client_id' => $clientId,
        ], 3600);

        $invoice = $request->query('invoice', 'INV-2023-007');

        return redirect()->route('paymaya.payment', [
            'invoice' => $invoice,
            'token' => $token,
        ]);
    }
    public function Invoice(Request $request, string $invoiceNo): View|RedirectResponse
    {   
        if (!$request->attributes->has('uisp_user') || !$request->attributes->has('invoice')) {
            abort(404, 'User or Invoice not found');
        }

        $invoice = $request->attributes->get('invoice'); // UispInvoiceDto
        $user    = $request->attributes->get('uisp_user'); // UispClientDto

        // Check if invoice is overdue
        if ($invoice->dueDate) {
            $dueDate = \Carbon\Carbon::parse($invoice->dueDate);
            if ($dueDate->isPast()) {
                return view('payment-overdue', [
                    'invoiceNo' => $invoice->number,
                    'dueDate' => $invoice->dueDate,
                ]);
            }
        }

        // Save to DB if not already saved
        $existingInvoice = \App\Models\Invoice::where('invoice_no', $invoice->number)->first();

        if (!$existingInvoice) {
            $payment = \App\Models\Payment::create([
                'payment_status'   => 'UNPAID',
                'total_amount'     => $invoice->amountToPay,
                'maya_checkout_id' => 'PENDING_' . $invoice->number,
            ]);

            $existingInvoice = \App\Models\Invoice::create([
                'invoice_no'       => $invoice->number,
                'uisp_customer_id' => $user->id,
                'payment_id'       => $payment->id,
            ]);
        }

        // Check if invoice is already paid
        $payment = $existingInvoice->payment;
        if ($payment && $payment->isSuccessful()) {
            return view('payment-already-paid', [
                'invoice' => $existingInvoice,
                'payment' => $payment,
            ]);
        }

        return view('payment', compact('user', 'invoice'));
    }
}
