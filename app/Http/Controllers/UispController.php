<?php

namespace App\Http\Controllers;

use App\Services\UispService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\JwtService;
use Illuminate\Http\RedirectResponse;

class UispController extends Controller
{
    public function __construct(
        protected UispService $uispService,
        protected JwtService $jwtService,
    ) {
    }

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
}
